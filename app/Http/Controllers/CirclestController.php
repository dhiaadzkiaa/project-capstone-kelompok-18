<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CirclestController extends Controller
{
    /**
     * Login
     */
    public function login(Request $r)
    {
        $v = $r->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($v + ['active' => true])) {
            return back()
                ->withErrors([
                    'email' => 'Email atau kata sandi salah.'
                ])
                ->onlyInput('email');
        }

        $r->session()->regenerate();

        return redirect('/');
    }

    /**
     * Logout
     */
    public function logout(Request $r)
    {
        Auth::logout();

        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Mengambil data user yang sedang login
     */
    private function user()
    {
        $u = Auth::user()->fresh();

        abort_unless($u && $u->active, 403);

        return $u;
    }


    public function transactionProof($id)
    {
        $u = $this->user();

        $s = DB::table('submissions')
            ->where('id', $id)
            ->first();

        abort_unless($s, 404);

        abort_unless(
            in_array($u->role, ['Admin','Ketua']) ||
            (int) $s->user_id === (int) $u->id,
            403
        );

        abort_unless(
            $s->proof_path &&
            Storage::disk('local')->exists($s->proof_path),
            404
        );

        return Storage::disk('local')->response(
            $s->proof_path,
            $s->proof_name
        );
    }


    /**
     * Halaman utama
     */
    public function home()
    {
        if ($this->user()->role === 'Ketua') return redirect()->route('ketua.dashboard');
        return view('circlest', [
            'account' => $this->user()
        ]);
    }

    /**
     * Mengambil seluruh data aplikasi
     */
    public function data()
    {
        $u = $this->user();
        abort_if($u->role === 'Ketua', 403);
        $admin = $u->role === 'Admin';

        /*
         * ==========================================
         * DATA PENGAJUAN
         * ==========================================
         */

        $q = DB::table('submissions')
            ->join('users', 'users.id', '=', 'submissions.user_id')
            ->select('submissions.*', 'users.name');

        if (!$admin) {
            $q->where('submissions.user_id', $u->id);
        }

        $rows = $q->orderByDesc('submissions.id')
            ->get()
            ->map(fn($s) => [
                'id' => (string) $s->id,

                'can_edit' => (int) $s->user_id === (int) $u->id
                    && in_array($s->status, [
                        'Menunggu Verifikasi',
                        'Perlu Revisi'
                    ]),

                'name' => $s->name,
                'title' => $s->title,
                'proof_name' => $s->proof_name,
                'proof_url' => $s->proof_path
                    ? url('/transaction-proof/' . $s->id)
                    : null,
                'program' => $s->program,
                'type' => $s->type,
                'amount' => (int) $s->amount,
                'status' => $s->status,
                'note' => $s->note ?? '',
                'date' => substr($s->created_at, 0, 10),
                'history' => json_decode($s->history, true),
            ]);

        /*
         * ==========================================
         * DATA MONITORING ANGGARAN 2026
         * ==========================================
         */

        $budget = null;

        if ($admin) {

            $budgetRows = DB::table('budget_accounts')
                ->where('year', 2026)
                ->orderBy('account_code')
                ->get();

            $accounts = $budgetRows->map(function ($item) {

                $total = (int) $item->budget_total;
                $realized = (int) $item->actual_ytd;

                return [
                    'code' => $item->account_code,
                    'name' => trim($item->account_name),
                    'drk' => $item->drk_code,

                    'total' => $total,
                    'realized' => $realized,
                    'remaining' => max(0, $total - $realized),

                    'percent' => $total > 0
                        ? round(($realized / $total) * 100, 2)
                        : 0,

                    'budget' => [
                        (int) $item->budget_q1,
                        (int) $item->budget_q2,
                        (int) $item->budget_q3,
                        (int) $item->budget_q4,
                    ],

                    'actual' => [
                        (int) $item->actual_q1,
                        (int) $item->actual_q2,
                        (int) $item->actual_q3,
                        (int) $item->actual_q4,
                    ],
                ];
            });

            $budgetTotal = $accounts->sum('total');
            $actualTotal = $accounts->sum('realized');

            $budget = [
                'year' => 2026,

                'total' => $budgetTotal,
                'actual' => $actualTotal,

                'remaining' => max(
                    0,
                    $budgetTotal - $actualTotal
                ),

                'percent' => $budgetTotal > 0
                    ? round(
                        ($actualTotal / $budgetTotal) * 100,
                        2
                    )
                    : 0,

                'accounts' => $accounts->values(),
            ];
        }

        /*
         * ==========================================
         * DATA PROFIL PENGGUNA
         * ==========================================
         */

        $p = array_merge(
            [
                'phone' => '',
                'unit' => 'CoE CIRCLEST',
                'language' => 'Bahasa Indonesia',
                'notifications' => true,
            ],
            json_decode($u->profile ?? '{}', true),
            [
                'name' => $u->name,
                'email' => $u->email,
                'job' => $u->role,
            ]
        );

        /*
         * ==========================================
         * PENGATURAN ORGANISASI
         * ==========================================
         */

        $settings = array_merge(
            [
                'org' => 'CoE CIRCLEST',
                'unit' => '',
                'address' => '',
                'email' => '',
                'phone' => '',
                'website' => '',
                'newRequest' => true,
                'statusChange' => true,
                'reminder' => true,
                'daily' => false,
                'timezone' => 'Asia/Jakarta',
            ],
            json_decode(
                DB::table('organization_settings')
                    ->where('id', 1)
                    ->value('data') ?? '{}',
                true
            )
        );

        /*
         * ==========================================
         * RESPONSE DATA KE JAVASCRIPT
         * ==========================================
         */

        return response()->json([
            'role' => $u->role,

            'requests' => $rows,

            // DATA ANGGARAN 2026
            'budget' => $budget,

            // DATA PENGGUNA
            'users' => $admin
                ? DB::table('users')
                    ->select(
                        'id',
                        'name',
                        'email',
                        'role',
                        'active',
                        'created_at'
                    )
                    ->get()
                    ->map(fn($x) => [
                        'id' => $x->id,
                        'name' => $x->name,
                        'email' => $x->email,
                        'role' => $x->role,
                        'active' => (bool) $x->active,
                        'date' => substr($x->created_at, 0, 10),
                    ])
                : [],

            // DATA PROFIL
            'profiles' => [
                'profil' => $p,
                'akun' => $p,
            ],

            // PENGATURAN ORGANISASI
            'settings' => $settings,
        ]);
    }

    /**
     * Menangani seluruh aksi aplikasi
     */
    public function action(Request $r)
    {
        $u = $this->user();
        $a = $r->input('action');
        abort_if($u->role === 'Ketua', 403);
        $admin = $u->role === 'Admin';

        if (in_array($a, [
            'decision',
            'user-form',
            'remove-user',
            'settings-form'
        ])) {
            abort_unless($admin, 403);
        }

        DB::transaction(function () use ($r, $u, $a) {

            switch ($a) {

                /**
                 * Membuat pengajuan baru
                 */
                case 'submission':

                    $v = $r->validate([
                        'title' => 'required|string|max:200',
                        'program' => 'required|string|max:200',
                        'type' => [
                            'required',
                            Rule::in([
                                'Pengeluaran',
                                'Pendapatan',
                                'Program/Kegiatan'
                            ])
                        ],
                        'amount' => 'required|integer|min:1|max:1000000000000',
                        'note' => 'nullable|string|max:500',
                        'proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                    ]);


            unset($v['proof']);

            if ($r->hasFile('proof')) {

                abort_unless(
                    in_array($v['type'], ['Pendapatan', 'Pengeluaran']),
                    422
                );

                $file = $r->file('proof');

                $path = $file->store(
                    'transaction-proofs',
                    'local'
                );

                abort_unless(
                    $path,
                    500,
                    'Gagal menyimpan bukti transaksi.'
                );

                $v['proof_path'] = $path;
                $v['proof_name'] = $file->getClientOriginalName();
            }


                                DB::table('submissions')->insert(
                                    $v + [
                                        'user_id' => $u->id,
                                        'history' => '[]',
                                        'created_at' => now(),
                                        'updated_at' => now(),
                                    ]
                                );

                                break;

                            /**
                             * Mengedit atau menghapus pengajuan
                             */
                            case 'edit-submission':
                            case 'delete-submission':

                                $id = $r->validate([
                                    'id' => 'required|integer'
                                ])['id'];

                                $s = DB::table('submissions')
                                    ->where('id', $id)
                                    ->where(function ($query) use ($u) {
                                        if ($u->role !== 'Admin') {
                                            $query->where('user_id', $u->id);
                                        } else {
                                            $query->whereIn('type', [
                                                'Pendapatan',
                                                'Pengeluaran'
                                            ])->orWhere('user_id', $u->id);
                                        }
                                    })
                                    ->lockForUpdate()
                                    ->first();

                    abort_unless(
                        $s && in_array($s->status, [
                            'Menunggu Verifikasi',
                            'Perlu Revisi'
                        ]),
                        403
                    );

                    if ($a === 'delete-submission') {
                        DB::table('submissions')
                            ->where('id', $id)
                            ->delete();

                        break;
                    }

                    $v = $r->validate([
                        'title' => 'required|string|max:200',
                        'program' => 'required|string|max:200',
                        'type' => 'required|in:Pengeluaran,Pendapatan,Program/Kegiatan',
                        'amount' => 'required|integer|min:1|max:1000000000000',
                    ]);

                    DB::table('submissions')
                        ->where('id', $id)
                        ->update(
                            $v + [
                                'status' => 'Menunggu Verifikasi',
                                'updated_at' => now(),
                            ]
                        );

                    break;

                /**
                 * Admin memberikan keputusan pengajuan
                 */
                case 'decision':

                    $v = $r->validate([
                        'id' => 'required|integer',
                        'status' => 'required|in:Disetujui,Ditolak,Perlu Revisi',
                        'note' => 'nullable|string|max:500|required_unless:status,Disetujui',
                    ]);

                    $s = DB::table('submissions')
                        ->where('id', $v['id'])
                        ->lockForUpdate()
                        ->first();

                    abort_unless(
                        $s && in_array($s->status, [
                            'Menunggu Verifikasi',
                            'Perlu Revisi'
                        ]),
                        409
                    );

                    if ($v['status'] === 'Disetujui') $v['status'] = 'Menunggu Keputusan';
                    $h = json_decode($s->history, true) ?: [];

                    $h[] = [
                        'status' => $v['status'],
                        'note' => $v['note'] ?? '',
                        'date' => now()->toDateString(),
                        'actor' => $u->id,
                    ];

                    DB::table('submissions')
                        ->where('id', $s->id)
                        ->update([
                            'status' => $v['status'],
                            'note' => $v['note'] ?? '',
                            'history' => json_encode($h),
                            'updated_at' => now(),
                        ]);

                    break;

                /**
                 * Menambah atau mengedit akun pengguna
                 */
                case 'user-form':

                    $id = $r->input('id');

                    $v = $r->validate([
                        'name' => 'required|string|max:100',

                        'email' => [
                            'required',
                            'email',
                            'max:150',
                            Rule::unique('users')->ignore(
                                $id === 'new' ? null : (int) $id
                            ),
                        ],

                        'role' => 'required|in:Admin,Bendahara,Ketua',
                        'active' => 'required|boolean',

                        'password' => (
                            $id === 'new' ? 'required' : 'nullable'
                        ) . '|string|min:8|max:72',
                    ]);

                    abort_if(
                        (string) $u->id === (string) $id
                        && ($v['role'] !== 'Admin' || !$v['active']),
                        422,
                        'Tidak dapat menonaktifkan akun sendiri.'
                    );

                    if (!empty($v['password'])) {
                        $v['password'] = Hash::make($v['password']);
                    } else {
                        unset($v['password']);
                    }

                    if ($id === 'new') {

                        DB::table('users')->insert(
                            $v + [
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );

                    } else {

                        DB::table('users')
                            ->where('id', (int) $id)
                            ->update(
                                $v + [
                                    'updated_at' => now(),
                                ]
                            );
                    }

                    break;

                /**
                 * Menghapus akun pengguna
                 */
                case 'remove-user':

                    $id = $r->validate([
                        'id' => 'required|integer'
                    ])['id'];

                    abort_if(
                        $id == $u->id,
                        422,
                        'Tidak dapat menghapus akun sendiri.'
                    );

                    abort_if(
                        DB::table('submissions')
                            ->where('user_id', $id)
                            ->exists(),
                        422,
                        'Akun memiliki pengajuan; nonaktifkan akun.'
                    );

                    DB::table('users')
                        ->where('id', $id)
                        ->delete();

                    break;

                /**
                 * Mengubah profil pengguna
                 */
                case 'profile-form':

                    $v = $r->validate([
                        'name' => 'required|string|max:100',

                        'email' => [
                            'required',
                            'email',
                            Rule::unique('users')->ignore($u->id),
                        ],

                        'phone' => 'nullable|string|max:50',
                        'unit' => 'nullable|string|max:120',
                    ]);

                    $p = array_merge(
                        json_decode($u->profile ?? '{}', true),
                        [
                            'phone' => $v['phone'] ?? '',
                            'unit' => $v['unit'] ?? '',
                        ]
                    );

                    DB::table('users')
                        ->where('id', $u->id)
                        ->update([
                            'name' => $v['name'],
                            'email' => $v['email'],
                            'profile' => json_encode($p),
                        ]);

                    break;

                /**
                 * Mengubah preferensi pengguna
                 */
                case 'preferences':

                    $v = $r->validate([
                        'language' => 'required|in:Bahasa Indonesia,English',
                        'notifications' => 'required|boolean',
                    ]);

                    DB::table('users')
                        ->where('id', $u->id)
                        ->update([
                            'profile' => json_encode(
                                array_merge(
                                    json_decode($u->profile ?? '{}', true),
                                    $v
                                )
                            ),
                        ]);

                    break;

                /**
                 * Mengubah kata sandi
                 */
                case 'password-form':

                    $v = $r->validate([
                        'current' => 'required|current_password',
                        'password' => 'required|string|min:8|max:72|confirmed',
                    ]);

                    DB::table('users')
                        ->where('id', $u->id)
                        ->update([
                            'password' => Hash::make($v['password']),
                        ]);

                    break;

                /**
                 * Mengubah pengaturan organisasi
                 */
                case 'settings-form':

                    $v = $r->validate([
                        'org' => 'required|string|max:120',
                        'unit' => 'nullable|string|max:120',
                        'address' => 'nullable|string|max:180',
                        'email' => 'nullable|email',
                        'phone' => 'nullable|string|max:50',
                        'website' => 'nullable|url',

                        'newRequest' => 'required|boolean',
                        'statusChange' => 'required|boolean',
                        'reminder' => 'required|boolean',
                        'daily' => 'required|boolean',

                        'timezone' => 'required|in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura',
                    ]);

                    DB::table('organization_settings')
                        ->updateOrInsert(
                            ['id' => 1],
                            ['data' => json_encode($v)]
                        );

                    break;

                /**
                 * Aksi tidak dikenal
                 */
                default:

                    abort(422, 'Aksi tidak dikenal');
            }
        });

        return $this->data();
    }
}
