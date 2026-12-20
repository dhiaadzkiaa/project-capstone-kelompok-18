<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Auth,Hash};
class KetuaController extends Controller {
 private function guard(){ $u=Auth::user()->fresh(); abort_unless($u && $u->active && $u->role==='Ketua',403); return $u; }
 private function rows(){return DB::table('submissions')->join('users','users.id','=','submissions.user_id')->select('submissions.*','users.name','users.role as submitter_role');}
 private function period(Request $r){return $r->validate(['period'=>'nullable|date_format:Y-m'])['period'] ?? now()->format('Y-m');}
 private function ledger($period){return $this->rows()->where('status','Disetujui')->whereIn('type',['Pendapatan','Pengeluaran'])->whereBetween('submissions.updated_at',[$period.'-01 00:00:00',\Carbon\Carbon::parse($period.'-01')->endOfMonth()->format('Y-m-d H:i:s')])->orderBy('submissions.updated_at')->get();}
 private function totals($ledger){$income=$ledger->where('type','Pendapatan')->sum('amount');$expense=$ledger->where('type','Pengeluaran')->sum('amount');return compact('income','expense')+['balance'=>$income-$expense];}
 public function dashboard(Request $r){$user=$this->guard();$period=$this->period($r);$totals=$this->totals($this->ledger($period));$counts=DB::table('submissions')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total','status');$rows=$this->rows()->where('status','Menunggu Keputusan')->orderByDesc('submissions.id')->limit(5)->get();return view('ketua',['page'=>'dashboard']+compact('user','period','totals','counts','rows'));}
 public function finance(Request $r)
{
    $user = $this->guard();
    $period = $this->period($r);

    // Mengambil transaksi pada bulan yang dipilih
    $ledger = $this->ledger($period);
    $totals = $this->totals($ledger);

    $year = (int) substr($period, 0, 4);

    // Total pendapatan dan pengeluaran bulanan
    $totalIncome = $totals['income'];
    $totalExpense = $totals['expense'];

    // Menyiapkan data Minggu 1 sampai Minggu 5
    $weeks = [];

    for ($i = 0; $i < 5; $i++) {
        $weeks[$i] = [
            'income' => 0,
            'expense' => 0,
            'income_percent' => 0,
            'expense_percent' => 0,
        ];
    }

    // Mengelompokkan transaksi berdasarkan minggu
    foreach ($ledger as $transaction) {
        $day = (int) substr($transaction->updated_at, 8, 2);
        $week = intdiv($day - 1, 7);

        if ($transaction->type === 'Pendapatan') {
            $weeks[$week]['income'] += $transaction->amount;
        } else {
            $weeks[$week]['expense'] += $transaction->amount;
        }
    }

    // Menghitung persentase setiap minggu
    foreach ($weeks as $i => $week) {
        $weeks[$i]['income_percent'] = $totalIncome > 0
            ? round(($week['income'] / $totalIncome) * 100, 1)
            : 0;

        $weeks[$i]['expense_percent'] = $totalExpense > 0
            ? round(($week['expense'] / $totalExpense) * 100, 1)
            : 0;
    }

    // Mengambil data anggaran berdasarkan tahun
    $budgetAccounts = DB::table('budget_accounts')
        ->where('year', $year)
        ->orderBy('account_code')
        ->get();

    $budgetTotals = [
        'budget' => $budgetAccounts->sum('budget_total'),
        'actual' => $budgetAccounts->sum('actual_ytd'),
        'remaining' => $budgetAccounts->sum('budget_total')
            - $budgetAccounts->sum('actual_ytd'),
    ];

    return view('ketua', [
        'page' => 'finance',
        'user' => $user,
        'period' => $period,
        'ledger' => $ledger,
        'totals' => $totals,
        'weeks' => $weeks,
        'budgetAccounts' => $budgetAccounts,
        'budgetTotals' => $budgetTotals,
    ]);
}
 public function export(Request $r){$this->guard();$period=$this->period($r);$ledger=$this->ledger($period);return response()->streamDownload(function()use($ledger){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Tanggal','Judul','Jenis','Nominal','Saldo'],',','"','');$balance=0;foreach($ledger as $x){$balance+=($x->type==='Pendapatan'?1:-1)*$x->amount;$title=preg_match('/^[\s=+@-]/u',$x->title)?"'".$x->title:$x->title;fputcsv($f,[substr($x->updated_at,0,10),$title,$x->type,$x->amount,$balance],',','"','');}fclose($f);},'laporan-'.$period.'.csv',['Content-Type'=>'text/csv; charset=UTF-8']);}

public function queue(Request $r)
{
    $user = $this->guard();

    $v = $r->validate([
        'q' => 'nullable|string|max:200',
        'type' => 'nullable|in:Pendapatan,Pengeluaran,Program/Kegiatan',
        'status' => 'nullable|in:Menunggu Keputusan,Disetujui,Ditolak,Semua',
    ]);

    $q = $this->rows()->whereIn('status', [
        'Menunggu Keputusan',
        'Disetujui',
        'Ditolak'
    ]);

    $status = $v['status'] ?? 'Menunggu Keputusan';

    if ($status !== 'Semua') {
        $q->where('status', $status);
    }

    if (!empty($v['type'])) {
        $q->where('type', $v['type']);
    }

    if (!empty($v['q'])) {
        $keyword = $v['q'];

        $q->where(function ($search) use ($keyword) {
            $search->where('title', 'like', '%' . $keyword . '%')
                   ->orWhere('users.name', 'like', '%' . $keyword . '%');
        });
    }

    $rows = $q->orderByDesc('submissions.id')
              ->paginate(10)
              ->withQueryString();

    return view('ketua', [
        'page' => 'queue',
        'user' => $user,
        'rows' => $rows,
        'status' => $status,
    ]);
}

 public function detail($id){$user=$this->guard();$row=$this->rows()->where('submissions.id',$id)->whereIn('status',['Menunggu Keputusan','Disetujui','Ditolak'])->first();abort_unless($row,404);return view('ketua',['page'=>'detail']+compact('user','row'));}
 public function decision(Request $r,$id){$u=$this->guard();$v=$r->validate(['status'=>'required|in:Disetujui,Ditolak','note'=>'nullable|string|max:500|required_if:status,Ditolak']);DB::transaction(function()use($id,$v,$u){$s=DB::table('submissions')->where('id',$id)->lockForUpdate()->first();abort_unless($s && $s->status==='Menunggu Keputusan',409,'Pengajuan sudah diproses atau belum diverifikasi.');$h=json_decode($s->history,true)?:[];$h[]=['status'=>$v['status'],'note'=>$v['note']??'','date'=>now()->toDateString(),'actor'=>$u->id];DB::table('submissions')->where('id',$id)->update(['status'=>$v['status'],'note'=>$v['note']??'','history'=>json_encode($h),'updated_at'=>now()]);});return redirect()->route('ketua.detail',$id)->with('success','Keputusan berhasil disimpan.');}
 public function settings(){return view('ketua',['page'=>'settings','user'=>$this->guard()]);}
 public function password(Request $r){$u=$this->guard();$v=$r->validate(['current_password'=>'required|current_password','password'=>'required|string|min:12|confirmed']);$u->password=Hash::make($v['password']);$u->save();$r->session()->regenerate();return back()->with('success','Kata sandi diperbarui.');}
}
