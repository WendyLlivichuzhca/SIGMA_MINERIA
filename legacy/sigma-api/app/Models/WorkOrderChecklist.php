<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkOrderChecklist extends Model
{
    protected $table = 'checklists_ot';
    public $timestamps = false;
    protected $fillable = ['work_order_id', 'task', 'is_done', 'done_at', 'notes', 'order'];
    protected $casts = ['is_done' => 'boolean', 'done_at' => 'datetime'];

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
