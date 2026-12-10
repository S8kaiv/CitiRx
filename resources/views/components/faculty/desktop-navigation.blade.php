@php
    $facultyUser = auth()->user();
    $openInterventions = $facultyUser?->role === 'faculty' && $facultyUser->cohort_id
        ? \App\Models\FacultyIntervention::query()
            ->where('faculty_id', $facultyUser->user_id)
            ->where('is_completed', false)
            ->whereHas('targetUser', fn ($q) => $q
                ->where('cohort_id', $facultyUser->cohort_id)
                ->where('role', 'student')
                ->whereNull('deleted_at'))
            ->count()
        : 0;
@endphp

<div class="admin-nav-group-label">
    Cohort &amp; Support
</div>

<x-admin.nav-link
    :href="route('faculty.dashboard')"
    label="Dashboard"
    icon="dashboard"
    :active="request()->routeIs('faculty.dashboard')"
/>

<x-admin.nav-link
    :href="route('faculty.cohorts.index')"
    label="My Cohort"
    icon="cohorts"
    :active="request()->routeIs('faculty.cohorts.*')"
/>

<x-admin.nav-link
    :href="route('faculty.interventions.index')"
    label="Interventions"
    icon="participants"
    :badge="$openInterventions"
    :active="request()->routeIs('faculty.interventions.*')"
/>

<x-admin.nav-link
    :href="route('faculty.item-analysis.index')"
    label="Item Analysis"
    icon="analytics"
    :active="request()->routeIs('faculty.item-analysis.*')"
/>

<div class="admin-nav-group-label">
    Micro Pearls
</div>

<x-admin.nav-link
    :href="route('content.pearls.index')"
    label="Manage Pearls"
    icon="questions"
    :active="request()->routeIs('content.pearls.*') && ! request()->routeIs('content.pearls.imports.*')"
/>

<x-admin.nav-link
    :href="route('content.pearls.imports.create')"
    label="Import Pearls"
    icon="imports"
    :active="request()->routeIs('content.pearls.imports.*')"
/>

<x-admin.nav-link
    :href="route('pearls.index')"
    label="Pearl Library"
    icon="pearls"
    :active="request()->routeIs('pearls.*')"
/>
