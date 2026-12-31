<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sliders', function (Blueprint $table) {
            $table->enum('type', ['services','sales','clothes','host','maid','nano'])->change();
        });
        if (Schema::hasTable('nano_settings')) {
            $config = json_decode(DB::table('nano_settings')->where('id',1)->value('config') ?? '{}', true);
            if (!empty($config['banner']) && !DB::table('sliders')->where('type','nano')->exists()) {
                DB::table('sliders')->insert(['type'=>'nano','status'=>'active','image_ar'=>$config['banner'],
                    'image_en'=>$config['banner'],'created_at'=>now(),'updated_at'=>now()]);
            }
        }
    }

    public function down(): void
    {
        if (DB::table('sliders')->where('type','nano')->exists()) {
            throw new RuntimeException('Archive Nano slides before reverting the slider type.');
        }
        Schema::table('sliders', function (Blueprint $table) {
            $table->enum('type', ['services','sales','clothes','host','maid'])->change();
        });
    }
};
