<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\JobApplication;
use App\Models\Student;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CompanyController extends Controller
{
    public function showRegisterForm()
    {
        return view('company.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255|unique:company,company_name',
            'location' => 'required|string|max:255',
            'phone' => 'required|string|max:15',
            'email' => 'required|email|unique:company,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $company = new Company();
        $company->company_name = $request->company_name;
        $company->location = $request->location;
        $company->phone = $request->phone;
        $company->email = $request->email;
        $company->password = Hash::make($request->password);
        $company->save();

        return redirect()->route('company.login')->with('success', 'تم تسجيل الشركة بنجاح! الرجاء تسجيل الدخول.');
    }

    public function showLoginForm()
    {
        return view('company.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string',
            'password' => 'required|string',
        ]);

        Log::info('Attempting login for company: ' . $request->company_name);

        $company = Company::where('company_name', $request->company_name)->first();

        if (!$company) {
            Log::warning('Company not found: ' . $request->company_name);
            return back()->withErrors(['company_name' => 'اسم الشركة غير موجود.']);
        }

        if (!Hash::check($request->password, $company->password)) {
            Log::warning('Invalid password for company: ' . $request->company_name);
            return back()->withErrors(['password' => 'كلمة المرور غير صحيحة.']);
        }

        Auth::guard('company')->login($company);
        Log::info('Login successful for company: ' . $request->company_name);

        return redirect()->route('company.home')->with('success', 'تم تسجيل الدخول بنجاح!');
    }

    public function logout(Request $request)
    {
        Auth::guard('company')->logout();
        return redirect()->route('company.login')->with('success', 'تم تسجيل الخروج بنجاح!');
    }

    public function showCompanyHome(Request $request)
    {
        // التحقق مما إذا كانت نتائج الفلترة المتقدمة موجودة في الجلسة
        if ($request->session()->has('closestStudents')) {
            $closestStudents = $request->session()->get('closestStudents');
            // تخطي السطر الأول (العناوين) إذا كان موجودًا
            $closestStudents = array_slice($closestStudents, 1);

            // جلب أرقام المعرفات (IDs) للطلاب الأقرب
            $studentIds = array_column($closestStudents, 0);

            // جلب الطلاب بناءً على المعرفات مع تطبيق الـ pagination
            $query = Student::whereIn('id', $studentIds);

            // تطبيق ترتيب الطلاب بناءً على ترتيب closestStudents
            $orderByCase = 'CASE id ';
            foreach ($studentIds as $index => $id) {
                $orderByCase .= "WHEN {$id} THEN {$index} ";
            }
            $orderByCase .= 'END';

            $students = $query->orderByRaw($orderByCase)
                            ->paginate(10); // تغيير العدد إلى 10

            Log::info('Students fetched based on closestStudents:', $students->toArray());

            // إزالة closestStudents من الجلسة بعد الاستخدام (اختياري)
            $request->session()->forget('closestStudents');
        } else {
            // إذا لم تكن هناك نتائج فلترة متقدمة، قم بجلب الطلاب مع الفلترة العادية
            $query = Student::query()->distinct('id');

            if ($request->has('specialization') && !empty($request->specialization)) {
                $query->where('specialization', $request->specialization);
            }

            if ($request->has('programming_language') && !empty($request->programming_language)) {
                $query->whereJsonContains('programming_languages', $request->programming_language);
            }

            // جلب جميع الطلاب المُفلترين دون pagination مؤقتاً
            $filteredStudents = $query->get();

            // تخزين الطلاب المُفلترين في الجلسة لاستخدامهم في حساب المسافة
            $request->session()->put('filtered_students', $filteredStudents->toArray());

            // إعادة تطبيق الـ pagination على الطلاب المُفلترين للعرض
            $students = $query->paginate(2000); // تغيير العدد إلى 10

            Log::info('Students fetched for company home:', $students->toArray());
        }

        return view('company.company-home', compact('students'));
    }

    public function showEmployees()
    {
        $jobApplications = JobApplication::where('company_id', Auth::guard('company')->id())
            ->whereNotNull('student_id') // التأكد من وجود student_id
            ->with(['student', 'company'])
            ->get();

        // جلب الطلبات التي ليس لها student_id (طلبات التوظيف العامة)
        $generalApplications = JobApplication::where('company_id', Auth::guard('company')->id())
            ->whereNull('student_id')
            ->get();

        return view('company.employees', compact('jobApplications', 'generalApplications'));
    }

    public function showStudentDetails($studentId)
    {
        $student = Student::with('programmingLanguages')->findOrFail($studentId);
        return view('company.student-details', compact('student'));
    }

    public function notifyStudent(Request $request, $studentId)
    {
        $request->validate([
            'interview_details' => 'required|string',
        ]);

        $company = Auth::guard('company')->user();
        $interviewDetails = $request->interview_details;

        // إنشاء طلب توظيف جديد مع الطالب المحدد
        $jobApplication = new JobApplication();
        $jobApplication->specialization = 'تم اختياره من قبل الشركة';
        $jobApplication->gender = 'Male';
        $jobApplication->course = 'غير محدد';
        $jobApplication->hiring = 'On';
        $jobApplication->company_id = $company->id;
        $jobApplication->student_id = $studentId;
        $jobApplication->response = 'pending';
        $jobApplication->save();

        // إنشاء الإشعار
        $message = "تم إرسال طلب لك من شركة {$company->company_name} للتوظيف!\n" .
                   "يمكنك التواصل مع الشركة عبر:\n" .
                   "رقم الهاتف: {$company->phone}\n" .
                   "البريد الإلكتروني: {$company->email}\n" .
                   "تفاصيل المقابلة: {$interviewDetails}";

        Notification::create([
            'student_id' => $studentId,
            'company_id' => $company->id,
            'message' => $message,
            'interview_details' => $interviewDetails,
            'is_read' => false,
            'created_at' => now(),
        ]);

        return redirect()->route('company.student-details', $studentId)->with('success', 'تم إرسال الإشعار بنجاح!');
    }

    public function deleteJobApplication($jobApplicationId)
    {
        $jobApplication = JobApplication::findOrFail($jobApplicationId);

        // التحقق من أن الطلب يخص الشركة المسجلة حاليًا
        if ($jobApplication->company_id !== Auth::guard('company')->id()) {
            return redirect()->route('company.employees')->with('error', 'غير مصرح لك بحذف هذا الطلب.');
        }

        // حذف الطلب
        $jobApplication->delete();

        return redirect()->route('company.employees')->with('success', 'تم حذف الطلب بنجاح!');
    }

    public function runClustering(Request $request)
    {
        // استدعاء DataExportController لتصدير المواقع
        $exportController = new DataExportController();
        $exportResult = $exportController->exportLocations();

        if (isset($exportResult['error'])) {
            Log::error('Failed to export locations: ' . $exportResult['error']);
            return redirect()->route('company.home')->with('error', $exportResult['error']);
        }

        // تشغيل سكربت Python لحساب المسافات باستخدام base_path()
        $pythonScript = base_path('ml_models/kmeans_clustering.py');
        $command = "python " . escapeshellarg($pythonScript) . " 2>&1";
        $output = shell_exec($command);

        if (strpos($output, 'Successfully saved') === false) {
            Log::error('Failed to run clustering script: ' . $output);
            return redirect()->route('company.home')->with('error', 'فشل في تشغيل الفلترة المتقدمة: ' . $output);
        }

        // قراءة ملف closest_students.csv
        $closestStudentsFile = storage_path('app/closest_students.csv');
        if (!file_exists($closestStudentsFile)) {
            Log::error('Closest students file not found at: ' . $closestStudentsFile);
            return redirect()->route('company.home')->with('error', 'لم يتم العثور على ملف الطلاب الأقرب');
        }

        $closestStudents = array_map('str_getcsv', file($closestStudentsFile));
        if (empty($closestStudents) || count($closestStudents) <= 1) { // التأكد من أن الملف يحتوي على بيانات (غير العنوان فقط)
            Log::error('No valid data in closest_students.csv');
            return redirect()->route('company.home')->with('error', 'لا توجد بيانات طلاب مفلترة لعرضها');
        }

        // تخزين النتائج في الجلسة
        $request->session()->put('closestStudents', $closestStudents);

        return redirect()->route('company.home')->with('success', 'تم تشغيل الفلترة المتقدمة بنجاح!');
    }
}