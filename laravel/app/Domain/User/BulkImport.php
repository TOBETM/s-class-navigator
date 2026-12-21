<?php

namespace App\Domain\User;

class BulkImport
{
    public static function parse(array $lines, array $existingNims = [], array $existingEmails = []): array
    {
        $errors = [];
        $rows = [];
        $seenNim = [];
        $seenEmail = [];
        $existingNimLookup = array_flip($existingNims);
        $existingEmailLookup = array_flip(array_map('strtolower', $existingEmails));

        foreach ($lines as $index => $raw) {
            $lineNumber = $index + 1;
            $line = trim($raw);

            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode(',', $line));

            if (count($parts) !== 3 || $parts[0] === '' || $parts[1] === '' || $parts[2] === '') {
                $errors[] = "Baris {$lineNumber}: format harus NIM, Nama, Email";

                continue;
            }

            [$nim, $name, $email] = $parts;
            $email = strtolower($email);

            if (! preg_match('/^\d{5,12}$/', $nim)) {
                $errors[] = "Baris {$lineNumber}: NIM harus 5 -12 angka";

                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! preg_match('/^[^\s@]+@([a-z0-9-]+\.)*binus\.ac\.id$/i', $email)) {
                $errors[] = "Baris {$lineNumber}: email Binus tidak valid";

                continue;
            }

            if (isset($seenNim[$nim]) || isset($seenEmail[$email])
                || isset($existingNimLookup[$nim]) || isset($existingEmailLookup[$email])) {
                $errors[] = "Baris {$lineNumber}: NIM atau email duplikat";

                continue;
            }
            $seenNim[$nim] = true;
            $seenEmail[$email] = true;
            $rows[] = ['nim' => $nim, 'name' => $name, 'email' => $email];
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'rows' => []];
        }

        if ($rows === []) {
            return ['ok' => false, 'errors' => ['Tidak ada data untuk diimport.'], 'rows' => []];
        }

        return ['ok' => true, 'errors' => [], 'rows' => $rows];
    }

    public static function toUserAttributes(array $row, int $angkatanId, int $clubId): array
    {
        return [
            'nim' => $row['nim'],
            'name' => $row['name'],
            'email' => $row['email'],
            'password' => $row['nim'],
            'role' => 'student',
            'angkatan_id' => $angkatanId,
            'club_id' => $clubId,
            'must_change_password' => true,
        ];
    }
}
