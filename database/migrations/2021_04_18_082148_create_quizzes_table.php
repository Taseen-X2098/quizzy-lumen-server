<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateQuizzesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        DB::statement(<<<SQL
            CREATE TABLE quizzes (
                user_id bigint UNSIGNED NOT NULL,
                quiz_id bigint UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(255) NOT NULL,
                questions json NOT NULL,
                answers json NOT NULL,
                total_mark int NOT NULL,
                theme_color VARCHAR(50) NOT NULL,
                published boolean default false,
                published_at bigint ,
                allow_number_of_responses VARCHAR(3),
                last_submission_time bigint,
                PRIMARY KEY (quiz_id),
                FOREIGN KEY (user_id) references users(id)
            );
        SQL);

        Schema::table('quizzes', function (Blueprint $table) {
            $table->boolean('deleted')->default(false);
            $table->boolean('require_extra_info')->default(false);
            $table->json('extra_infos')->default('[]');
            $table->string('password')->nullable();
            $table->boolean('require_password')->default(false);
            $table->string('description')->default('');
            $table->longText('logo')->nullable();
            $table->boolean('has_logo')->default(false);
        });

        DB::statement(<<<SQL
            CREATE INDEX unique__user_id__quiz_id ON quizzes(user_id, quiz_id);
        SQL);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('quizzes');
    }
}
