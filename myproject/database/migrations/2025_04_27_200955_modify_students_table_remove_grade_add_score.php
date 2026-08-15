<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // إزالة الحقل grade إذا كان موجودًا
            if (Schema::hasColumn('students', 'grade')) {
                $table->dropColumn('grade');
            }

            // إضافة الحقل score إذا لم يكن موجودًا
            if (!Schema::hasColumn('students', 'score')) {
                $table->float('score')->after('gender');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'score')) {
                $table->dropColumn('score');
            }
            if (!Schema::hasColumn('students', 'grade')) {
                $table->string('grade', 20)->after('score');
            }
        });
    }
};