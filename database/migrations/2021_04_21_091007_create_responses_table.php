<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateResponsesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('responses', function (Blueprint $table) {
            $table->id('response_id');
            $table->bigInteger('user_id')->unsigned();
            $table->bigInteger('quiz_id')->unsigned();
            $table->string('marks', 255)->default('0');
            $table->json('responses');
            $table->foreign('quiz_id')->references('quiz_id')->on('quizzes');
            $table->foreign('user_id')->references('id')->on('users');
            $table->json('evaluations')->default('{}');
            $table->json('extra_infos')->default('{}');
        });

        DB::statement(<<<SQL
            CREATE UNIQUE INDEX unique__user_id__quiz_id__on__responses ON responses(user_id, quiz_id);
        SQL);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('responses');
        // DB::statement("DROP INDEX unique__user_id__quiz_id__on__responses");
    }
}
