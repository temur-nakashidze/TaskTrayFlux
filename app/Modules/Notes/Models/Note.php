<?php

namespace App\Modules\Notes\Models;

use App\Models\User;
use App\Modules\Notes\Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $folder_id
 * @property string $title
 * @property string|null $body
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'folder_id', 'title', 'body'])]
#[UseFactory(NoteFactory::class)]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @return BelongsTo<NoteFolder, $this> */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(NoteFolder::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
