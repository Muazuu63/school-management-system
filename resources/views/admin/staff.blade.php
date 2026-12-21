@extends('layouts.app')
@section('title', 'Staff & Assignments')
@section('page_title', 'Staff & Teacher Assignments')

@section('content')
@php
    $canEditStaff = ! auth()->user()->hasRole('super_admin');

    $allSections = $classes->flatMap(fn ($c) => $c->sections->map(fn ($s) => [
        'id' => (string) $s->id,
        'class_id' => (int) $c->id,
        'label' => $s->name === 'None' ? $c->name : $c->name.' – '.$s->name,
    ]))->values();

    $allSubjects = $classes->flatMap(fn ($c) => $c->subjects->map(fn ($sub) => [
        'id' => (string) $sub->id,
        'class_id' => (int) $c->id,
        'name' => $sub->name,
    ]))->values();
@endphp

<div class="space-y-5" x-data="{
    // Dynamic Class -> Subject filter for Assign Teacher
    assignSecId: @js((string) ($allSections->first()['id'] ?? '')),
    assignSubId: '',
    sectionClassMap: @js($allSections->pluck('class_id', 'id')),
    subjectsList: @js($allSubjects),
    filteredSubjects() {
        const clsId = this.sectionClassMap[this.assignSecId];
        if (!clsId) return [];
        return this.subjectsList.filter(s => s.class_id === Number(clsId));
    },
    onAssignSectionChange() {
        const allowed = this.filteredSubjects().map(s => s.id);
        if (!allowed.includes(this.assignSubId)) {
            this.assignSubId = '';
        }
    },

    // Edit Staff Modal
    editOpen: false,
    editUrl: '',
    editName: '',
    editEmpNo: '',
    editDesignation: '',
    editDepartment: '',
    editPhone: '',
    editSalary: '',
    editRole: 'teacher',
    editStatus: 'active',
    openEditStaff(emp) {
        this.editUrl = emp.updateUrl;
        this.editName = emp.name;
        this.editEmpNo = emp.employee_no;
        this.editDesignation = emp.designation;
        this.editDepartment = emp.department || '';
        this.editPhone = emp.phone;
        this.editSalary = emp.basic_salary;
        this.editRole = emp.role;
        this.editStatus = emp.status;
        this.editOpen = true;
    }
}">
    @if($canEditStaff)
        <div class="grid lg:grid-cols-2 gap-5">
            <div class="erp-card p-5">
                <h2 class="font-bold text-gray-900 text-sm mb-3">Add Staff / Teacher</h2>
                <form action="{{ route('admin.staff.store') }}" method="POST" autocomplete="off" class="grid sm:grid-cols-2 gap-2.5">
                    @csrf
                    <input type="text" name="name" required placeholder="Full Name" autocomplete="off" class="erp-input">
                    <input type="text" name="employee_no" required placeholder="Employee ID (T1005)" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="erp-input font-mono">
                    <input type="text" name="designation" required placeholder="Designation" autocomplete="off" class="erp-input">
                    <input type="text" name="phone" required placeholder="Phone" autocomplete="off" class="erp-input">
                    <input type="number" name="basic_salary" required placeholder="Basic Salary" autocomplete="off" class="erp-input">
                    <select name="role" class="erp-input">
                        <option value="teacher">Teacher</option>
                        <option value="accountant">Accountant</option>
                        <option value="librarian">Librarian</option>
                        <option value="admin">Admin</option>
                    </select>
                    <x-password-input name="password" minlength="8" placeholder="Password (8+)" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="rounded-lg border-gray-300 py-2" />
                    <button class="rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold py-2 shadow-sm">Create Staff</button>
                </form>
            </div>

            <div class="erp-card p-5">
                <h2 class="font-bold text-gray-900 text-sm mb-3">Assign Teacher to Section &amp; Subject</h2>
                <form action="{{ route('admin.assignments.store') }}" method="POST" class="grid sm:grid-cols-2 gap-2.5">
                    @csrf
                    <select name="employee_id" required class="erp-input">
                        @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user->name }} ({{ $emp->employee_no }})</option>@endforeach
                    </select>
                    <select name="section_id" x-model="assignSecId" @change="onAssignSectionChange()" required class="erp-input">
                        @foreach($allSections as $sec)
                            <option value="{{ $sec['id'] }}">{{ $sec['label'] }}</option>
                        @endforeach
                    </select>
                    <select name="subject_id" x-model="assignSubId" class="erp-input">
                        <option value="">All / Class Teacher</option>
                        <template x-for="sub in filteredSubjects()" :key="sub.id">
                            <option :value="sub.id" :selected="sub.id === assignSubId" x-text="sub.name"></option>
                        </template>
                    </select>
                    <label class="flex items-center gap-2 text-xs font-medium text-gray-700 px-2">
                        <input type="checkbox" name="is_class_teacher" value="1" class="accent-amber-600">
                        <span>Class Teacher</span>
                    </label>
                    <button class="sm:col-span-2 erp-btn-primary text-xs py-2">Save Assignment</button>
                </form>
            </div>
        </div>
    @else
        <div class="rounded-xl bg-gray-100 ring-1 ring-gray-200 px-4 py-2.5 text-xs font-semibold text-gray-600">
            Read-Only View — Super Admin cannot add, edit, or remove staff or assignments.
        </div>
    @endif

    <!-- Staff Directory -->
    <div class="erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2">
            <h2 class="font-bold text-gray-900 text-sm">Staff Directory ({{ $employees->count() }})</h2>
            <div class="flex gap-2">
                <a href="{{ route('admin.academics') }}" class="erp-btn-secondary text-xs">← Classes</a>
                <a href="{{ route('admin.timetable') }}" class="erp-btn-secondary text-xs">Routine →</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                    <tr>
                        <th class="text-left px-4 py-2.5">ID</th>
                        <th class="text-left px-4 py-2.5">Name</th>
                        <th class="text-left px-4 py-2.5">Role</th>
                        <th class="text-left px-4 py-2.5">Designation</th>
                        <th class="text-left px-4 py-2.5">Phone</th>
                        <th class="text-right px-4 py-2.5">Salary</th>
                        <th class="text-center px-4 py-2.5">Status</th>
                        @if($canEditStaff)
                            <th class="text-right px-4 py-2.5">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($employees as $emp)
                        @php
                            $empPayload = [
                                'updateUrl' => route('admin.staff.update', $emp),
                                'name' => $emp->user?->name ?? '',
                                'employee_no' => $emp->employee_no,
                                'designation' => $emp->designation,
                                'department' => $emp->department ?? '',
                                'phone' => $emp->phone,
                                'basic_salary' => (float) $emp->basic_salary,
                                'role' => $emp->user?->roleValue() ?? 'teacher',
                                'status' => $emp->status,
                            ];
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-amber-700">{{ $emp->employee_no }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $emp->user?->name }}</td>
                            <td class="px-4 py-3 text-xs capitalize text-gray-600">{{ $emp->user?->roleValue() }}</td>
                            <td class="px-4 py-3 text-xs text-gray-700">{{ $emp->designation }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $emp->phone }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-xs font-semibold text-gray-800">{{ number_format((float) $emp->basic_salary, 0) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $emp->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </td>
                            @if($canEditStaff)
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <button type="button"
                                            @click="openEditStaff(@js($empPayload))"
                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-amber-100 hover:text-amber-800 transition">
                                        Edit
                                    </button>
                                    @if($emp->user_id !== auth()->id())
                                        <form action="{{ route('admin.staff.destroy', $emp) }}" method="POST" class="inline" onsubmit="return confirm('আপনি কি নিশ্চিত {{ addslashes(($emp->user?->name ?? 'Staff').' ('.$emp->employee_no.')') }} কে রিমুভ করতে চান? (আগে অটো ব্যাকআপ নেওয়া হবে)');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-rose-200 hover:bg-rose-600 hover:text-white transition">
                                                Remove
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEditStaff ? 8 : 7 }}" class="px-4 py-8 text-center text-gray-400">No staff members found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Teacher Assignments -->
    <div class="erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100">
            <h2 class="font-bold text-gray-900 text-sm">Teacher Class &amp; Subject Assignments ({{ $assignments->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                    <tr>
                        <th class="text-left px-4 py-2.5">Teacher</th>
                        <th class="text-left px-4 py-2.5">Class &amp; Section</th>
                        <th class="text-left px-4 py-2.5">Subject</th>
                        <th class="text-center px-4 py-2.5">Class Teacher</th>
                        @if($canEditStaff)
                            <th class="text-right px-4 py-2.5">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($assignments as $a)
                        @php
                            $secLabel = $a->section?->name === 'None' ? $a->schoolClass?->name : ($a->schoolClass?->name.' – '.$a->section?->name);
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $a->employee?->user?->name }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $secLabel }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">{{ $a->subject?->name ?? 'All Subjects' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($a->is_class_teacher)
                                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 ring-1 ring-amber-200 text-[11px] font-semibold">Yes</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            @if($canEditStaff)
                                <td class="px-4 py-3 text-right">
                                    <form action="{{ route('admin.assignments.destroy', $a) }}" method="POST" class="inline" onsubmit="return confirm('Remove this assignment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canEditStaff ? 5 : 4 }}" class="px-4 py-8 text-center text-gray-400">No assignments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($canEditStaff)
        <!-- Edit Staff Modal -->
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="editOpen = false">
            <div @click.outside="editOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Edit Staff Profile</div>
                        <h2 class="text-base font-bold text-gray-900" x-text="editName + ' (' + editEmpNo + ')'"></h2>
                    </div>
                    <button type="button" @click="editOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 text-lg leading-none">×</button>
                </div>

                <form :action="editUrl" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Full Name *</label>
                            <input type="text" name="name" x-model="editName" required class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Employee ID *</label>
                            <input type="text" name="employee_no" x-model="editEmpNo" required class="erp-input font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Designation *</label>
                            <input type="text" name="designation" x-model="editDesignation" required class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Department</label>
                            <input type="text" name="department" x-model="editDepartment" class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Phone *</label>
                            <input type="text" name="phone" x-model="editPhone" required class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Basic Salary *</label>
                            <input type="number" name="basic_salary" x-model="editSalary" required min="0" step="0.01" class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Role *</label>
                            <select name="role" x-model="editRole" class="erp-input">
                                <option value="teacher">Teacher</option>
                                <option value="accountant">Accountant</option>
                                <option value="librarian">Librarian</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Status *</label>
                            <select name="status" x-model="editStatus" class="erp-input">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">New Password (Optional — leave blank to keep current)</label>
                        <x-password-input name="password" minlength="8" placeholder="Leave blank to keep unchanged" autocomplete="new-password" class="rounded-lg border-gray-300 py-2" />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="editOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="erp-btn-primary text-xs">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
