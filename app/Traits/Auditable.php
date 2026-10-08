<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        // Создание
        static::created(function ($model) {
            $model->writeAudit('Создание');
        });

        // Изменение
        static::updated(function ($model) {

            // Вход пользователя обновляет только last_login_at.
            // Это не должно попадать в журнал изменений.
            if (
                class_basename($model) === 'User' &&
                $model->isDirty('last_login_at') &&
                count($model->getDirty()) === 1
            ) {
                return;
            }

            $action = 'Изменение';

            // Архивирование / восстановление
            if ($model->isDirty('deleted_at')) {
                $action = $model->deleted_at
                    ? 'Архивирование'
                    : 'Восстановление';
            }

            $model->writeAudit($action);
        });

        // Удаление
        static::deleted(function ($model) {
            $model->writeAudit('Удаление');
        });
    }

    protected function writeAudit(string $action): void
    {
        if (!Auth::check()) {
            return;
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'entity_type' => class_basename($this),
            'entity_id' => $this->getKey(),
            'action' => $action,
            'created_at' => now(),
        ]);
    }
}