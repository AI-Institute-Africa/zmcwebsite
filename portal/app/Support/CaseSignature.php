<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds the signature block used on outgoing case responses, emails and PDFs.
 *
 * A staff member can draw a signature on the canvas, reuse the signature saved
 * on their profile, and choose to save a newly drawn one for next time.
 */
class CaseSignature
{
    public static function designation(User $user): string
    {
        $designation = trim((string) $user->getAttribute('designation'));
        if ($designation !== '') {
            return $designation;
        }

        $role = $user->getRoleNames()->first();

        return $role ? Str::headline($role) : 'ZMC Officer';
    }

    /**
     * Resolve the signature for a reply from a drawn canvas or the saved profile
     * signature. Returns null when the officer did not sign.
     */
    public static function capture(Request $request, User $user): ?array
    {
        $path = null;
        $data = trim((string) $request->input('signature_data', ''));

        if (preg_match('#^data:image/(png|jpe?g);base64,(.+)$#s', $data, $matches)) {
            $binary = base64_decode($matches[2], true);
            if ($binary !== false && $binary !== '' && strlen($binary) <= 2 * 1024 * 1024) {
                $extension = str_starts_with(strtolower($matches[1]), 'jp') ? 'jpg' : 'png';
                $path = 'signatures/' . $user->id . '-' . Str::random(16) . '.' . $extension;
                Storage::disk('public')->put($path, $binary);

                if ($request->boolean('save_signature')) {
                    if ($user->signature_path) {
                        Storage::disk('public')->delete($user->signature_path);
                    }
                    $user->forceFill(['signature_path' => $path])->save();
                }
            }
        } elseif ($request->boolean('use_saved_signature') && $user->signature_path) {
            $path = $user->signature_path;
        }

        if (!$path) {
            return null;
        }

        return [
            'name'        => $user->name,
            'designation' => self::designation($user),
            'path'        => $path,
            'signed_at'   => now()->toIso8601String(),
        ];
    }

    /** Plain-text signature for emails sent with Mail::raw. */
    public static function textBlock(?array $signature): string
    {
        $name = $signature['name'] ?? 'ZMC Case Desk';
        $designation = $signature['designation'] ?? 'Zimbabwe Media Commission';

        return "\n\nYours faithfully,\n"
            . $name . "\n"
            . $designation . "\n"
            . "Zimbabwe Media Commission\n"
            . (config('organization.public_email') ?: 'info@zmc.co.zw')
            . ' | ' . (config('organization.foia_phone') ?: '')
            . "\n" . (config('organization.head_office_address') ?: '');
    }

    /** Base64 data URI so dompdf can render the signature without file access. */
    public static function imageDataUri(?string $path): ?string
    {
        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $mime = $disk->mimeType($path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($disk->get($path));
    }
}
