<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class QuestionPaper extends Model
{
    use BroadcastsSystemUpdates;
    use \Illuminate\Database\Eloquent\Concerns\HasUlids, \Illuminate\Database\Eloquent\SoftDeletes;

    protected $fillable = [
        'exam_id', 'subject_id', 'teacher_id', 'set_number', 
        'file_path', 'original_filename', 'is_selected', 
        'selection_type', 'selected_by'
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function selector()
    {
        return $this->belongsTo(User::class, 'selected_by');
    }
}
