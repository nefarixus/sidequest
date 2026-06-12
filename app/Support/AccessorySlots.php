<?php

namespace App\Support;

class AccessorySlots
{
    /** Тип в БД → слот экипировки */
    public static function slotForType(string $type): ?string
    {
        return match ($type) {
            'title' => 'title',
            'frame', 'avatar_overlay' => 'overlay',
            'icon' => 'icon',
            default => null,
        };
    }

    /** Слоты для unequip API */
    public static function validUnequipSlots(): array
    {
        return ['title', 'overlay', 'icon', 'frame'];
    }

    public static function isAvatarFrameType(string $type): bool
    {
        return in_array($type, ['frame', 'avatar_overlay'], true);
    }
}
