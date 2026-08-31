<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum DoneNextState: string
{
    use HasLabel;

    case AddNextAction = 'ADD_NEXT_ACTION';
    case StartWaiting = 'START_WAITING';
    case InternalReview = 'INTERNAL_REVIEW';
    case ClientReview = 'CLIENT_REVIEW';
    case Collection = 'COLLECTION';
    case CloseProject = 'CLOSE_PROJECT';
    case DecideLater = 'DECIDE_LATER';

    public function label(): string
    {
        return match ($this) {
            self::AddNextAction => 'Tambah next action',
            self::StartWaiting => 'Mulai waiting',
            self::InternalReview => 'Pindah ke Internal Review',
            self::ClientReview => 'Pindah ke Client Review',
            self::Collection => 'Pindah ke Collection',
            self::CloseProject => 'Tutup project',
            self::DecideLater => 'Putuskan nanti',
        };
    }
}
