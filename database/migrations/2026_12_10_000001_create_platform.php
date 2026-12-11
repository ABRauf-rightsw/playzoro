<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'roles' => 'name! permissions:j',
        'users_extra' => 'phone!? code!? role_id:r? suspended:b private:b avatar:t? accepted_at:d?',
        'catalog' => 'kind# slug! name active:b position:i settings:j',
        'memberships' => 'user_id:r plan_id:c terms:j starts_at:d ends_at:d? reason',
        'wallets' => 'user_id:r! balance:i',
        'wallet_transactions' => 'user_id:r amount:i balance:i type# reference! reason:t?',
        'mining_sessions' => 'user_id:r membership_id:r slot! day# reward:i due_at:d completed_at:d?',
        'payments' => 'user_id:r plan_id:c method_id:c terms:j method:j amount:i sender account reference!? paid_on receipt? remarks:t? status# decision:t?',
        'game_sessions' => 'user_id:r game_id:c token! rules:j challenge:j expires_at:d score:i reward:i status#',
        'claims' => 'user_id:r reward_id:c day# reference! amount:i',
        'referrals' => 'user_id:r friend_id:u! rewarded_at:d?',
        'redemptions' => 'user_id:r amount:i paisa:i account method status#',
        'tickets' => 'user_id:r subject category status# priority assigned_id:u?',
        'replies' => 'ticket_id:r user_id:r message:t attachment?',
        'ad_events' => 'ad_id:c event visitor#',
        'logs' => 'user_id:u? kind# action detail:t? ip?',
        'notifications' => 'type notifiable_id:i# notifiable_type data:t read_at:d?',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table => $fields) {
            $extra = $table === 'users_extra';
            Schema::{$extra ? 'table' : 'create'}($extra ? 'users' : $table, function (Blueprint $t) use ($fields, $extra, $table) {
                if (! $extra) {
                    if ($table === 'notifications') {
                        $t->uuid('id')->primary();
                    } else {
                        $t->id();
                    }$t->timestamps();
                    $t->index('created_at');
                }
                foreach (explode(' ', $fields) as $field) {
                    [$name,$type] = array_pad(explode(':', str_replace(['!', '?', '#'], '', $field)), 2, 's');
                    $target = match ($type) {
                        'r' => str($name)->beforeLast('_id')->plural()->toString(),'u' => 'users','c' => 'catalog',default => null
                    };
                    $col = match ($type) {
                        'r','u','c' => $t->foreignId($name),'i' => $t->bigInteger($name)->default(0),'d' => $t->dateTime($name)->index(),'j' => $t->json($name),'b' => $t->boolean($name)->default(false),'t' => $t->text($name),default => $t->string($name)
                    };
                    if (str_contains($field, '?')) {
                        $col->nullable();
                    }
                    if (str_contains($field, '!')) {
                        $col->unique();
                    }
                    if (str_contains($field, '#')) {
                        $col->index();
                    }
                    if ($target) {
                        $col->constrained($target);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(self::TABLES)) as $name) {
            if ($name === 'users_extra') {
                Schema::table('users', function ($t) {
                    $t->dropConstrainedForeignId('role_id');
                    $t->dropColumn(['phone', 'code', 'suspended', 'private', 'avatar', 'accepted_at']);
                });
            } else {
                Schema::dropIfExists($name);
            }
        }
    }
};
