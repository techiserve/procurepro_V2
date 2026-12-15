<?php

namespace App\Http\Controllers;
use App\Models\userrole;
use App\Models\User;
use App\Models\Bank;
use App\Models\Department;
use App\Models\Departmentapproval;
use App\Models\Bankaccount;
use App\Models\Company;
use App\Models\Rolepermission;
use App\Support\BankAccountType;
use Alert;
use App\Models\CompanyRole;
use App\Models\Gl;
use App\Models\Frequisition;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MasterController extends Controller
{
    public function manageRole()
    {
         $users = userrole::where('id' ,'>',3)->where('companyId', Auth::user()->companyId)->get();
    
        return view('master.manageRole', compact('users'));
    }


    public function department()
    {
         $roles = userrole::where('id' ,'>',3)->where('companyId', Auth::user()->companyId)->get();
         $departments = Department::where('companyId', Auth::user()->companyId)->get();
         $users = User::where('companyId', Auth::user()->companyId)->get();
    
        return view('master.department',compact('roles','departments','users'));
    }

    public function banks()
    {  
        $companyId = Auth::user()->companyId;

        $banks = Bank::all();

        return view('master.banks', compact('banks'));
    }


    public function bankAccount()
    {  
        $companyId = Auth::user()->companyId;

        $banks = Bank::all();
        $bankaccounts = Bankaccount::where('companyId', Auth::user()->companyId)->get();

        return view('master.bankAccount', compact('banks','bankaccounts'));
    }

    public function gls(Request $request)
    {
        $this->authorizeMasterPages();
        $companyId = Auth::user()->companyId;
        $search = trim((string) $request->query('q', ''));

        $gls = Gl::where('companyId', $companyId)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('account', 'like', "%{$search}%")
                        ->orWhere('accountDescription', 'like', "%{$search}%")
                        ->orWhere('accountType', 'like', "%{$search}%");
                });
            })
            ->orderBy('account')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $editing = $request->filled('edit')
            ? Gl::where('companyId', $companyId)->findOrFail($request->query('edit'))
            : null;
        $accountTypes = Gl::where('companyId', $companyId)
            ->whereNotNull('accountType')
            ->where('accountType', '!=', '')
            ->distinct()
            ->orderBy('accountType')
            ->pluck('accountType');

        return view('master.gls', compact('gls', 'editing', 'accountTypes', 'search'));
    }

    public function glStore(Request $request)
    {
        $this->authorizeMasterPages();
        $data = $this->validateGl($request);
        Gl::create($data + ['companyId' => Auth::user()->companyId]);

        return redirect()->route('master.gls.index')->with('success', 'GL account added.');
    }

    public function glUpdate(Request $request, string $id)
    {
        $this->authorizeMasterPages();
        $gl = Gl::where('companyId', Auth::user()->companyId)->findOrFail($id);
        $gl->update($this->validateGl($request));

        return redirect()->route('master.gls.index')->with('success', 'GL account updated.');
    }

    public function glDestroy(string $id)
    {
        $this->authorizeMasterPages();
        Gl::where('companyId', Auth::user()->companyId)->findOrFail($id)->delete();

        return redirect()->route('master.gls.index')->with('success', 'GL account deleted.');
    }

    private function validateGl(Request $request): array
    {
        return $request->validate([
            'account' => ['required', 'string', 'max:255'],
            'accountDescription' => ['required', 'string', 'max:255'],
            'accountType' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function authorizeMasterPages(): void
    {
        $user = Auth::user();
        abort_unless(
            in_array((int) $user->userrole, [2, 3], true)
                || Rolepermission::where('role_id', $user->userrole)
                    ->where('companyId', $user->companyId)
                    ->where('permission', 'Master Pages')
                    ->exists(),
            403
        );
    }

    public function banksStore(Request $request)
    {  
          $banks = Bank::where('name', $request->bankname)->first();  

          if($banks){
            
            return back()->with('error', 'Bank already exists!');
        }

        $userId = Auth::user()->id;
        $companyId = Auth::user()->companyId;
       
        $bank = new Bank();
        $bank->name = $request->bankname;
        $bank->companyId =  $companyId;
        $bank->userId =  $userId;
        $bank->isActive =  $request->IsActive;     
        $bank->save();

        if($bank){

            return back()->with('success', 'Bank created successfully!');
        }
          return back()->with('error', 'Failed to create Bank!');
       
    }

    public function bankaccountStore(Request $request)
    {  

        $userId = Auth::user()->id;
        $companyId = Auth::user()->companyId;
       
        $bank = Bankaccount::where('accountNumber', $request->accountnumber)->first();

        if($bank){

            return back()->with('error', 'Bank Account exists!');
        }

        $bank = new Bankaccount();
        $bank->bankName = $request->bank;
        $bank->branch = $request->branchname;
        $bank->accountName = $request->accountname;
        $bank->accountType = BankAccountType::normalize($request->accounttype);
        $bank->accountNumber = $request->accountnumber;
        $bank->accountPurpose = $request->accountpurpose;
        $bank->branchCode = $request->branchcode;
        $bank->companyId =  $companyId;
        $bank->userId =  $userId;
        $bank->isActive =  $request->IsActive;     
        $bank->save();

        if($bank){

            return back()->with('success', 'Bank Account created successfully!');
        }
          return back()->with('error', 'Failed to create Bank Account!');
       
    }

    public function editrole($id)
    {
         $role = userrole::where('id', $id)->first();
         $permissions = Rolepermission::where('role_id', $id)->pluck('permission')->toArray();
    
        return view('master.editRole', compact('role','permissions'));
    }


    public function update(Request $request, string $id)
    {

          $updateRole = userrole::where('id', $id)->update([

            'name' => $request->roleName,
            'description' => $request->description,
            
          ]);

          if($updateRole){

            $clearPermission = Rolepermission::where('role_id',$id)->delete();
            $permission = 'permission';

            foreach ($request->all() as $key => $value) {

            if ($value != null && $key != 'roleName' && $key != 'description' && $key != '_token' && $key != '_method') {
            
             $role = new Rolepermission();
             $role->role_id = $id;
             $role->companyId = Auth::user()->companyId;
             $role->permission = $value; 
             $role->save();
      
                }
            }

        }

        if($updateRole && $role){
      
            return back()->with('success', 'Role updated successfully!');

        }else{

           return back()->with('error', 'Failed to update role!');
        }

    
    }


    public function departmentStore(Request $request)
    {  

      //  dd($request->all());

        $request->validate([
            'is_default_primary' => ['nullable', 'integer', 'min:0'],
            'is_default_secondary' => ['nullable', 'integer', 'min:0'],
        ]);
        if ($request->filled('is_default_primary') && $request->filled('is_default_secondary')) {
            throw ValidationException::withMessages([
                'is_default_primary' => 'Assign a bank account to only one PR or PO approval role.',
            ]);
        }

        $selectedPrimary = $request->filled('is_default_primary') ? (int) $request->input('is_default_primary') : null;
        $selectedSecondary = $request->filled('is_default_secondary') ? (int) $request->input('is_default_secondary') : null;
        if (($selectedPrimary !== null && (!$request->filled("role.$selectedPrimary") || !$request->filled("approval.$selectedPrimary")))
            || ($selectedSecondary !== null && (!$request->filled("secondary_role.$selectedSecondary") || !$request->filled("secondary_approval.$selectedSecondary")))) {
            throw ValidationException::withMessages([
                'is_default_primary' => 'Select a valid bank account approval role.',
            ]);
        }

        $userId = Auth::user()->id;
        $companyId = Auth::user()->companyId;

        $executive = new Department();
        $executive->name = $request->departmentname;
        $executive->userId = $userId;
        $executive->companyId = $companyId;
        $executive->IsActive = $request->IsActive;   
        $executive->notifications = $request->notifications;  
        $executive->po = $request->po;     
        $executive->save();
    

        $approval = $request->input('approval');
        $userrole = $request->input('role');

        $second_approval = $request->input('secondary_approval');
        $second_userrole = $request->input('secondary_role');

       

        if($executive){

        foreach($approval as $key => $n ) {

            $arrData[] = array(

                $companyrole = Departmentapproval::create([

                    'department' => $executive->name,
                    'mode' => 'PR',
                    'userId' => $userId,
                    'approvalId' =>$approval[$key],
                    'companyId' => $companyId,
                    'departmentId'  => $executive->id,
                    'IsBankAccount' => $selectedPrimary === $key ? $userrole[$key] : null,
                    'roleId'  => $userrole[$key]
                    
                ])
            );

        }  

        if($second_approval){

          
          foreach($second_approval as $key => $n ) {

              if($second_approval[$key] != null){        
        
            $arrData[] = array(

                $companyrole = Departmentapproval::create([

                    'department' => $executive->name,
                    'mode' => 'PO',
                    'userId' => $userId,
                    'approvalId' =>$second_approval[$key],
                    'companyId' => $companyId,
                    'departmentId'  => $executive->id,
                    'IsBankAccount' => $selectedSecondary === $key ? $second_userrole[$key] : null,
                    'roleId'  => $second_userrole[$key]
                    
                ])
            );
        }

        }

        }




        }


        if($executive){

            return back()->with('success', 'Department created successfully!');
        }
          return back()->with('error', 'Failed to create Department!');
       
    }



    
    public function departmentUpdate(Request $request,$id)
    {  
         
      //  $request->all();
       // dd($request->all());  

        $request->validate([
            'is_default_primary' => ['nullable', 'integer', 'min:0'],
            'is_default_secondary' => ['nullable', 'integer', 'min:0'],
        ]);
        if ($request->filled('is_default_primary') && $request->filled('is_default_secondary')) {
            throw ValidationException::withMessages([
                'is_default_primary' => 'Assign a bank account to only one PR or PO approval role.',
            ]);
        }

        $selectedPrimary = $request->filled('is_default_primary') ? (int) $request->input('is_default_primary') : null;
        $selectedSecondary = $request->filled('is_default_secondary') ? (int) $request->input('is_default_secondary') : null;
        if (($selectedPrimary !== null && (!$request->filled("role_a.$selectedPrimary") || !$request->filled("approval_a.$selectedPrimary")))
            || ($selectedSecondary !== null && (!$request->filled("role_b.$selectedSecondary") || !$request->filled("approval_b.$selectedSecondary")))) {
            throw ValidationException::withMessages([
                'is_default_primary' => 'Select a valid bank account approval role.',
            ]);
        }

        $userId = Auth::user()->id;
        $companyId = Auth::user()->companyId;
        $approval_a = $request->input('approval_a');
        $userrole_a = $request->input('role_a');
        $approval_b = $request->input('approval_b');
        $userrole_b = $request->input('role_b');

        $submittedPrApprovals = [];
        foreach ((array) $approval_a as $key => $level) {
            if (isset($userrole_a[$key]) && $level !== null && $level !== '') {
                $submittedPrApprovals[(int) $level . ':' . (int) $userrole_a[$key]] = true;
            }
        }
        $removedPrApprovals = Departmentapproval::where('departmentId', $id)
            ->where('companyId', $companyId)
            ->where('mode', 'PR')
            ->get(['approvalId', 'roleId'])
            ->filter(function ($approval) use ($submittedPrApprovals) {
                return !isset($submittedPrApprovals[(int) $approval->approvalId . ':' . (int) $approval->roleId]);
            });
        if ($removedPrApprovals->isNotEmpty()) {
            $pendingOnRemovedRole = Frequisition::where('companyId', $companyId)
                ->where('department', $id)
                ->where('status', 1)
                ->where(function ($query) use ($removedPrApprovals) {
                    foreach ($removedPrApprovals as $approval) {
                        $query->orWhere(function ($query) use ($approval) {
                            $query->where('approvallevel', $approval->approvalId)
                                ->where('approvedby', $approval->roleId);
                        });
                    }
                })
                ->exists();
            if ($pendingOnRemovedRole) {
                throw ValidationException::withMessages([
                    'approval_a' => 'A pending requisition is awaiting a PR approval role or level being removed. Reassign it before changing this flow.',
                ]);
            }
        }
    
        
        $updatedepartment = Department::where('id', $id)->update([

           'name' => $request->departmentname,
           'IsActive' => $request->IsActive,
            'notifications' => $request->notifications
        ]);

        $department = Department::where('id', $id)->first();
        $deleteroles = Departmentapproval::where('departmentId', $department->id )->delete();

        if($deleteroles){

            foreach($approval_a as $key => $n ) {
    
                $arrData[] = array(
    
                    $companyrole = Departmentapproval::create([
    
                        'department' => $department->name,
                        'userId' => $userId,
                        'mode' => 'PR',
                        'approvalId' =>$approval_a[$key],
                        'companyId' => $companyId,
                        'departmentId'  => $department->id,
                        'IsBankAccount' => $selectedPrimary === $key ? $userrole_a[$key] : null,
                        'roleId'  => $userrole_a[$key]
                        
                    ])
                );
    
            }


            if($approval_b){

            foreach($approval_b as $key => $n ) {
    
                $arrData[] = array(
    
                    $companyrole_b = Departmentapproval::create([
    
                        'department' => $department->name,
                        'userId' => $userId,
                        'mode' => 'PO',
                        'approvalId' =>$approval_b[$key],
                        'companyId' => $companyId,
                        'departmentId'  => $department->id,
                        'IsBankAccount' => $selectedSecondary === $key ? $userrole_b[$key] : null,
                        'roleId'  => $userrole_b[$key]
                        
                    ])
                );
    
            }


            }


    
            }
        

        if($department){

            return redirect()->route('master.department')->with('success', 'Department updated successfully!');
        }
          return redirect()->route('master.department')->with('error', 'Failed to update Department!');
       
    }


    public function delete($id)
    {
         $role = userrole::where('id', $id)->delete();
         $permissions = Rolepermission::where('role_id', $id)->delete();
         $users = User::where('userrole', $id)->update([

           'isActive' => null

         ]);
    

         if($permissions && $role){
      
            return back()->with('success', 'Role deleted successfully!');

        }else{

           return back()->with('error', 'Failed to delete role!');
        }

        
    }



    public function bankaccountupdate(Request $request, string $id)
    {

    $record = Bankaccount::findOrFail($id);

     $data = $request->only(['bankName', 'branch','accountName','accountType','accountNumber','accountPurpose','branchCode']);
     if (array_key_exists('accountType', $data)) {
         $data['accountType'] = BankAccountType::normalize($data['accountType']);
     }
     $record->update($data);

     if($record){

        return redirect()->route('master.bankAccount')->with('success', 'Bank Account updated successfully!');

     }

    }

    

    public function bankaccountdelete($id)
    {
         $bank = Bankaccount::where('id', $id)->delete();
    
         if($bank){
      
            return back()->with('success', 'Bank Account deleted successfully!');

        }else{

           return back()->with('error', 'Failed to delete bank account!');
        }

        
    }

    public function departmentdelete($id)
    {
         $department = Department::where('id', $id)->delete();
         $da = Departmentapproval::where('departmentId', $id)->delete();
    
         if($department){
      
            return back()->with('success', 'Department  deleted successfully!');

        }else{

           return back()->with('error', 'Failed to delete department!');
        }

        
    }

    public function departmentedit($id)
    {
         $department = Department::where('id', $id)->first();
         $da = Departmentapproval::where('departmentId', $id)->where('mode','=','PR')->get();
         $da_b= Departmentapproval::where('departmentId', $id)->where('mode','=','PO')->get();
         $roles = Userrole::where('companyId', Auth::user()->companyId)->get();
   
         return view('master.departmentedit',compact('department','da','da_b','roles'));
        
    }

    public function bankaccountedit($id)
    {
         $bank = Bankaccount::where('id', $id)->first();
         $banks = Bank::all();
    
        return view('master.editbank',compact('bank','banks'));
    }


     public function bankedit($id)
    {
         //$bank = Bankaccount::where('id', $id)->first();
         $bank = Bank::where('id', $id)->first();  
         return view('master.editbanks',compact('bank'));
    }

      public function bankUpdate(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'isActive' => 'required|boolean',
        ]);

      //  dd($request->all());

        $classification = Bank::findOrFail($id);
        $classification->update($request->only('name', 'isActive'));

        return redirect()->route('master.banks')->with('success', 'Bank updated successfully.');
    }

    public function bankDelete($id)
    {
        $classification = Bank::findOrFail($id);
        $classification->delete();

        return redirect()->route('master.banks')->with('success', 'Bank deleted successfully.');
    }
}
