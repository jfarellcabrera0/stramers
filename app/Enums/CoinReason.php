<?php

namespace App\Enums;

enum CoinReason: string
{
    case StartingBalance = 'starting_balance';
    case PackPurchase = 'pack_purchase';
    case DuplicateRefund = 'duplicate_refund';
    case Achievement = 'achievement';
    case MatchReward = 'match_reward';
    case LevelUp = 'level_up';
    /** Repetidas del sobre gratis del tutorial (v0.4/09, CAP22-F01-AC04). */
    case TutorialReward = 'tutorial_reward';
    /** Recompensa de una misión recogida (v0.6/45). */
    case MissionReward = 'mission_reward';
    /** Cosmético comprado en la tienda (v0.6/46, GAP-095). */
    case CosmeticPurchase = 'cosmetic_purchase';
}
