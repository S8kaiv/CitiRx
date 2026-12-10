<x-admin.mobile-link
    :href="route('faculty.dashboard')"
    label="Dashboard"
    icon="dashboard"
    :active="request()->routeIs('faculty.dashboard')"
/>

<x-admin.mobile-link
    :href="route('faculty.cohorts.index')"
    label="Cohort"
    icon="cohorts"
    :active="request()->routeIs('faculty.cohorts.*')"
/>

<x-admin.mobile-link
    :href="route('faculty.interventions.index')"
    label="Support"
    icon="participants"
    :active="request()->routeIs('faculty.interventions.*')"
/>

<x-admin.mobile-link
    :href="route('faculty.item-analysis.index')"
    label="Items"
    icon="analytics"
    :active="request()->routeIs('faculty.item-analysis.*')"
/>

<x-admin.mobile-link
    :href="route('content.pearls.index')"
    label="Pearls"
    icon="questions"
    :active="request()->routeIs('content.pearls.*')"
/>

<x-admin.mobile-link
    :href="route('pearls.index')"
    label="Library"
    icon="pearls"
    :active="request()->routeIs('pearls.*')"
/>
