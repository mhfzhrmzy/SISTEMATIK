<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuruManajemenController extends Controller
{
    /**
     * Menampilkan daftar akun guru (digunakan dari halaman standalone /guru).
     */
    public function index()
    {
        $gurus = Guru::latest()->paginate(10);

        return view('guru.index', compact('gurus'));
    }

    /**
     * Menampilkan form edit akun guru.
     */
    public function edit(Guru $guru)
    {
        return view('guru.edit', ['admin' => $guru]);
    }

    /**
     * Menyimpan akun guru baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nip' => ['nullable', 'digits:18', 'unique:guru,nip', 'required_without:nik'],
            'nik' => ['nullable', 'digits:16', 'unique:guru,nik', 'required_without:nip'],
            'nama_lengkap' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z\s.,]+$/'],
            'password' => ['required', 'string', 'min:6'],
            'foto_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'nip.digits' => 'NIP wajib tepat 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar.',
            'nip.required_without' => 'NIP atau NIK wajib diisi.',
            'nik.digits' => 'NIK wajib tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'nik.required_without' => 'NIK atau NIP wajib diisi.',
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf, spasi, titik (.), dan koma (,).',
            'foto_profile.max' => 'Ukuran foto profil tidak boleh lebih dari 5 MB.',
        ]);

        if ($request->hasFile('foto_profile')) {
            $validated['foto_profile'] = $request->file('foto_profile')->store('guru/foto', 'public');
        }

        $validated['password'] = Hash::make($validated['password']);
        $validated['dibuat_oleh'] = Auth::guard('superadmin')->id();

        Guru::create($validated);

        $redirectRoute = $request->input('from') === 'superadmin' ? 'superadmin.index' : 'guru.index';
        $redirectParameters = $request->input('from') === 'superadmin' ? ['menu' => 'guru'] : [];

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', 'Akun guru berhasil ditambahkan.');
    }

    /**
     * Memperbarui data akun guru.
     */
    public function update(Request $request, Guru $guru)
    {
        $validated = $request->validate([
            'nip' => ['nullable', 'digits:18', Rule::unique('guru', 'nip')->ignore($guru->id), 'required_without:nik'],
            'nik' => ['nullable', 'digits:16', Rule::unique('guru', 'nik')->ignore($guru->id), 'required_without:nip'],
            'nama_lengkap' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z\s.,]+$/'],
            'password' => ['nullable', 'string', 'min:6'],
            'foto_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'nip.digits' => 'NIP wajib tepat 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar.',
            'nip.required_without' => 'NIP atau NIK wajib diisi.',
            'nik.digits' => 'NIK wajib tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'nik.required_without' => 'NIK atau NIP wajib diisi.',
            'nama_lengkap.regex' => 'Nama lengkap hanya boleh berisi huruf, spasi, titik (.), dan koma (,).',
            'foto_profile.max' => 'Ukuran foto profil tidak boleh lebih dari 5 MB.',
        ]);

        if ($request->hasFile('foto_profile')) {
            if ($guru->foto_profile) {
                Storage::disk('public')->delete($guru->foto_profile);
            }
            $validated['foto_profile'] = $request->file('foto_profile')->store('guru/foto', 'public');
        } else {
            unset($validated['foto_profile']);
        }

        $validated['password'] = $request->filled('password')
            ? Hash::make($validated['password'])
            : $guru->password;

        $guru->update($validated);

        $redirectRoute = $request->input('from') === 'superadmin' ? 'superadmin.index' : 'guru.index';
        $redirectParameters = $request->input('from') === 'superadmin' ? ['menu' => 'guru'] : [];

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', 'Akun guru berhasil diperbarui.');
    }

    /**
     * Menghapus akun guru beserta foto profilnya.
     */
    public function destroy(Guru $guru)
    {
        if ($guru->foto_profile) {
            Storage::disk('public')->delete($guru->foto_profile);
        }

        $guru->delete();

        $redirectRoute = request()->input('from') === 'superadmin' ? 'superadmin.index' : 'guru.index';
        $redirectParameters = request()->input('from') === 'superadmin' ? ['menu' => 'guru'] : [];

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', 'Akun guru berhasil dihapus.');
    }

    /**
     * Mengimpor data guru dari file CSV.
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'csv_file.required' => 'File CSV wajib diunggah.',
            'csv_file.mimes' => 'Format file harus berupa .csv',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        if (! $handle) {
            return back()->with('error', 'Gagal membaca file CSV.');
        }

        // 1. Baca baris pertama untuk deteksi delimiter (titik koma atau koma)
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return back()->with('error', 'File CSV kosong.');
        }

        // Hapus karakter UTF-8 BOM jika ada agar pengecekan header akurat
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        // Kembalikan pointer ke awal file setelah deteksi
        rewind($handle);

        $importedCount = 0;
        $skippedCount = 0;
        $skippedIds = [];
        $duplicateInFileIds = [];
        $overwriteCount = 0;
        $seenNips = [];
        $seenNiks = [];
        $isFirstRow = true;

        while (($row = fgetcsv($handle, 2000, $delimiter)) !== false) {
            if (empty(array_filter($row))) {
                continue;
            }

            // Bersihkan BOM pada sel pertama baris pertama
            if ($isFirstRow) {
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0] ?? '');
                $isFirstRow = false;
            }

            // Lewati baris header (baik 'nama_guru' maupun 'nama guru')
            $col0 = strtolower(trim($row[0] ?? ''));
            $col1 = strtolower(trim($row[1] ?? ''));
            if ($col0 === 'no' || in_array($col1, ['nama_guru', 'nama guru'])) {
                continue;
            }

            // Parse NIP (18 digit)
            $nipRaw = trim($row[2] ?? '');
            $digitsOnly = preg_replace('/[^0-9]/', '', $nipRaw);
            $nip = strlen($digitsOnly) === 18 ? $digitsOnly : null;

            // Parse NIK (16 digit)
            $nikRaw = trim($row[3] ?? '');
            $nikDigitsOnly = preg_replace('/[^0-9]/', '', $nikRaw);
            $nik = strlen($nikDigitsOnly) === 16 ? $nikDigitsOnly : null;

            $namaLengkap = trim($row[1] ?? '');
            $passwordRaw = trim($row[4] ?? '');

            // Cek duplikat di dalam file
            if ($nip && isset($seenNips[$nip])) {
                $duplicateInFileIds[] = $nip;
                $skippedCount++;
                continue;
            }
            if ($nik && isset($seenNiks[$nik])) {
                $duplicateInFileIds[] = $nik;
                $skippedCount++;
                continue;
            }

            // Minimal salah satu (NIP atau NIK) harus valid dan nama lengkap terisi
            if (($nip || $nik) && $namaLengkap !== '') {
                $password = $passwordRaw !== '' ? Hash::make($passwordRaw) : Hash::make('password123');

                $existing = null;
                if ($nip) {
                    $existing = Guru::where('nip', $nip)->first();
                }
                if (! $existing && $nik) {
                    $existing = Guru::where('nik', $nik)->first();
                }

                if ($existing) {
                    $overwriteCount++;
                    $existing->update([
                        'nip' => $nip ?? $existing->nip,
                        'nik' => $nik ?? $existing->nik,
                        'nama_lengkap' => $namaLengkap,
                        'password' => $password,
                        'dibuat_oleh' => Auth::guard('superadmin')->id(),
                    ]);
                } else {
                    Guru::create([
                        'nip' => $nip,
                        'nik' => $nik,
                        'nama_lengkap' => $namaLengkap,
                        'password' => $password,
                        'dibuat_oleh' => Auth::guard('superadmin')->id(),
                    ]);
                }

                if ($nip) {
                    $seenNips[$nip] = true;
                }
                if ($nik) {
                    $seenNiks[$nik] = true;
                }

                $importedCount++;
            } else {
                $skippedIds[] = $nip ?? $nik ?? ($namaLengkap ?: 'tanpa identitas');
                $skippedCount++;
            }
        }

        fclose($handle);

        $redirectRoute = $request->input('from') === 'superadmin' ? 'superadmin.index' : 'guru.index';
        $redirectParameters = $request->input('from') === 'superadmin' ? ['menu' => 'guru'] : [];

        $message = "Import guru: {$importedCount} berhasil";
        if (! empty($skippedIds)) {
            $message .= ', ' . count($skippedIds) . ' dilewati (NIP/NIK: ' . implode(', ', $skippedIds) . ')';
        }
        if (! empty($duplicateInFileIds)) {
            $message .= ' Peringatan: ' . count($duplicateInFileIds) . ' terduplikat (' . implode(', ', $duplicateInFileIds) . ')';
            if ($overwriteCount > 0) {
                $message .= ', ' . $overwriteCount . ' overwrite.';
            } else {
                $message .= '.';
            }
        } elseif ($overwriteCount > 0) {
            $message .= ' Peringatan: ' . $overwriteCount . ' overwrite.';
        }

        return redirect()->route($redirectRoute, $redirectParameters)->with('success', $message);
    }

    /**
     * Mengunduh template CSV yang otomatis terpisah per kolom di Excel.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_data_guru.csv"',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');

            // Tambahkan UTF-8 BOM agar Excel langsung mengenali format kolom
            fwrite($handle, "\xEF\xBB\xBF");

            // Gunakan titik koma (;) sebagai pemisah kolom
            fputcsv($handle, ['no', 'nama_guru', 'nip', 'nik', 'password'], ';');
            fputcsv($handle, [1, 'Budi Santoso, S.Pd', '199001012020011001', '3509010190010001', 'password123'], ';');

            fclose($handle);
        }, 200, $headers);
    }
}
