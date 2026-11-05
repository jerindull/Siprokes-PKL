<?php

namespace App\Filament;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar berupa inisial nama yang dibuat sendiri (SVG),
 * supaya panel admin tidak perlu internet (bawaan Filament memakai ui-avatars.com).
 */
class AvatarInisial implements AvatarProvider
{
    public function get(Model $record): string
    {
        $nama = Filament::getNameForDefaultAvatar($record);
        $inisial = collect(explode(' ', trim($nama)))
            ->filter()
            ->take(2)
            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->join('');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" fill="#dc2626"/>'
            . '<text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="Arial, sans-serif" font-size="26" font-weight="700" fill="#fff">'
            . e($inisial) . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
