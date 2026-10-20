<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Test;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::withCount([
            'tests as tests_count' => fn ($q) => $q->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED]),
        ]);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        $tests = $user->tests()
            ->whereIn('status', [Test::STATUS_COMPLETED, Test::STATUS_EXPIRED])
            ->latest('finished_at')
            ->limit(10)
            ->get();

        $transactions = $user->transactions()->latest()->limit(10)->get();
        $packages = $user->userPackages()->with('package')->latest()->get();

        return view('admin.users.show', compact('user', 'tests', 'transactions', 'packages'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Jangan pernah memakai password default yang bisa ditebak.
        if (empty($data['password'])) {
            throw ValidationException::withMessages([
                'password' => 'Password wajib diisi (minimal 8 karakter).',
            ]);
        }

        $data['password'] = Hash::make($data['password']);
        $data['free_quota'] = (int) setting('free_quota', config('catlab.free_quota', 5));

        $user = User::create($data);

        // Akun yang dibuat langsung oleh admin dianggap sudah terverifikasi,
        // karena admin yang menjamin keberadaan alamat email tersebut.
        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('admin.users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (! empty($request->password)) {
            $data['password'] = Hash::make($request->password);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Data user berhasil diperbarui.');
    }

    public function toggle(User $user): RedirectResponse
    {
        // Cegah admin menonaktifkan dirinya sendiri
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Status user diperbarui.');
    }

    public function addQuota(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'quota' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $user->increment('paid_quota', $validated['quota']);

        return back()->with('success', "{$validated['quota']} kuota tes ditambahkan untuk {$user->name}.");
    }
}
