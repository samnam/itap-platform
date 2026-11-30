<?php
namespace App\Imports;

use App\Models\Department;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class DepartmentsImport implements ToModel, WithHeadingRow, WithValidation
{
    protected $companyId;
    
    // 1. دي "الحصالة" اللي هنحوش فيها الأسماء المكررة
    public $skippedDepartments = []; 

    public function __construct($companyId)
    {
        $this->companyId = $companyId;
    }

    public function model(array $row)
    {
        $exists = Department::where('company_id', $this->companyId)
                            ->where('name', $row['name'])
                            ->exists();

        if ($exists) {
            // 2. لو موجود، ضيف الاسم في القائمة عشان نبلغ اليوزر بيه بعدين
            $this->skippedDepartments[] = $row['name'];
            
            return null; // تجاهل الصف
        }

        return new Department([
            'company_id'  => $this->companyId,
            'name'        => $row['name'],  
            'status'      => $row['status'] ?? 'active',  
            'description' => $row['description'] ?? null,
            'members'     => 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string', 
        ];
    }
}