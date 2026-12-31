<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_date_times', function (Blueprint $table) {
            $table->string('type', 32)->nullable()->change();
        });
        if (!Schema::hasTable('nano_settings')) {
            return;
        }
        $config=json_decode(DB::table('nano_settings')->where('id',1)->value('config') ?? '{}',true,512,JSON_THROW_ON_ERROR);
        $today=now('Asia/Riyadh')->startOfDay();
        DB::transaction(function () use ($config,$today) {
            foreach ($config['services'] ?? [] as $service) {
                foreach ($config['cities'] as $city) {
                    for ($i=0;$i<14;$i++) {
                        $date=$today->copy()->addDays($i);
                        if (!in_array($date->dayOfWeek,$service['days'])) {
                            continue;
                        }
                        foreach ($service['slots'] as $range) {
                            [$from,$to]=explode('-',$range);
                            DB::table('category_date_times')->insert([
                                'type'=>'nano','category_id'=>$service['id'],'city_id'=>$city,'date'=>$date->toDateString(),
                                'from'=>$from,'to'=>$to,'receiver_count'=>1,'delivery_count'=>0,'order_count'=>1,
                                'created_at'=>now(),'updated_at'=>now(),
                            ]);
                        }
                    }
                }
            }
        });
    }

    public function down(): void
    {
        if (DB::table('category_date_times')->where('type','nano')->exists()) {
            throw new RuntimeException('Archive Nano delivery slots before reverting the type column.');
        }
        Schema::table('category_date_times', function (Blueprint $table) {
            $table->enum('type',['clothes','services','sales','maid','host'])->nullable()->change();
        });
    }
};
