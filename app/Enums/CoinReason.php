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
    case Achievement = 'achievement';
}
