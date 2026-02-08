<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    Users,
    Activity,
    ClipboardList,
    FileText,
    Shield,
    BarChart3,
    UserCog,
    Menu,
    X,
    ChevronDown,
    Settings,
    LogOut,
    User,
    Bell,
    Building2,
} from 'lucide-vue-next';
import {
    Menu as HeadlessMenu,
    MenuButton as HeadlessMenuButton,
    MenuItems as HeadlessMenuItems,
    MenuItem as HeadlessMenuItem,
} from '@headlessui/vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);

const sidebarOpen = ref(false);
const userMenuOpen = ref(false);

import useAuth from '@/composables/useAuth';

const { isAdmin, isCoordinator, isPartner } = useAuth();

const roleDisplayNames = {
    super_admin: 'Super Admin',
    partner: 'Partner',
    mda: 'MDA',
    commissioner: 'Commissioner',
    desk_officer: 'Desk Officer',
    security: 'Security',
    justice: 'Justice',
    coordinator: 'Coordinator',
    read_only: 'Read Only',
};

const roleBadgeColors = {
    super_admin: 'bg-purple-100 text-purple-800',
    partner: 'bg-blue-100 text-blue-800',
    mda: 'bg-green-100 text-green-800',
    commissioner: 'bg-yellow-100 text-yellow-800',
    desk_officer: 'bg-indigo-100 text-indigo-800',
    security: 'bg-red-100 text-red-800',
    justice: 'bg-gray-100 text-gray-800',
    coordinator: 'bg-sky-100 text-sky-800',
    read_only: 'bg-slate-100 text-slate-800',
};

function getRoleDisplayName(role) {
    return role ? (roleDisplayNames[role] || role) : '';
}

function getRoleBadgeClass(role) {
    return role ? (roleBadgeColors[role] || 'bg-gray-100 text-gray-800') : '';
}

const navigation = computed(() => {
    if (isAdmin()) {
        return [
            { name: 'Dashboard', href: route('dashboard'), icon: LayoutDashboard, route: 'dashboard' },
            { name: 'Partners', href: route('partners.index'), icon: Users, route: 'partners.*' },
            { name: 'Activities', href: route('activities.index'), icon: Activity, route: 'activities.*' },
            { name: 'Assessments', href: route('assessments.index'), icon: ClipboardList, route: 'assessments.*' },
            { name: 'Reports', href: route('reports.index'), icon: FileText, route: 'reports.*' },
            { name: 'Security', href: route('security-alerts.index'), icon: Shield, route: 'security-alerts.*' },
            { name: 'Analytics', href: '#', icon: BarChart3, route: 'analytics.*' },
            { name: 'Users', href: '#', icon: UserCog, route: 'users.*' },
            { name: 'Settings', href: '/settings', icon: Settings, route: 'settings.*' },
        ];
    }

    if (isCoordinator()) {
        return [
            { name: 'Dashboard', href: route('dashboard'), icon: LayoutDashboard, route: 'dashboard' },
            { name: 'Partners', href: route('partners.index'), icon: Users, route: 'partners.*' },
            { name: 'Activities', href: route('activities.index'), icon: Activity, route: 'activities.*' },
            { name: 'Assessments', href: route('assessments.index'), icon: ClipboardList, route: 'assessments.*' },
            { name: 'Reports', href: route('reports.index'), icon: FileText, route: 'reports.*' },
            { name: 'Security', href: route('security-alerts.index'), icon: Shield, route: 'security-alerts.*' },
            { name: 'Analytics', href: '#', icon: BarChart3, route: 'analytics.*' },
        ];
    }

    if (isPartner()) {
        return [
            { name: 'Dashboard', href: route('dashboard'), icon: LayoutDashboard, route: 'dashboard' },
            { name: 'Our Activities', href: route('partner.activities.index'), icon: Activity, route: 'partner.activities.*' },
            { name: 'Our Assessments', href: route('assessments.index'), icon: ClipboardList, route: 'assessments.*' },
            { name: 'Our Reports', href: route('reports.index'), icon: FileText, route: 'reports.*' },
            { name: 'Help', href: '#', icon: Shield, route: 'help' },
        ];
    }

    return [
        { name: 'Dashboard', href: route('dashboard'), icon: LayoutDashboard, route: 'dashboard' },
    ];
});

const isActive = (routePattern) => {
    const currentRoute = route().current();
    if (!currentRoute) return false;
    
    if (routePattern.includes('*')) {
        const pattern = routePattern.replace('*', '.*');
        return new RegExp(`^${pattern}$`).test(currentRoute);
    }
    
    return currentRoute === routePattern;
};

const handleLogout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="min-h-screen bg-[#f5f7fb]">
        <!-- Mobile sidebar backdrop -->
        <Transition
            enter-active-class="transition-opacity ease-linear duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity ease-linear duration-300"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="sidebarOpen"
                class="fixed inset-0 z-40 bg-gray-600 bg-opacity-75 lg:hidden"
                @click="sidebarOpen = false"
            />
        </Transition>

        <!-- Sidebar -->
        <div
            :class="[
                'fixed inset-y-0 left-0 z-50 w-64 transform bg-gradient-to-b from-[#003366] to-[#00509e] transition-transform duration-300 ease-in-out lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="flex h-full flex-col">
                <!-- Logo -->
                <div class="flex h-16 items-center justify-between px-6">
                    <Link :href="route('dashboard')" class="flex items-center space-x-2">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white/10">
                            <Shield class="h-6 w-6 text-white" />
                        </div>
                        <span class="text-xl font-bold text-white">ZIMS</span>
                    </Link>
                    <button
                        @click="sidebarOpen = false"
                        class="lg:hidden text-white hover:text-gray-200"
                    >
                        <X class="h-6 w-6" />
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 space-y-1 px-3 py-4 overflow-y-auto">
                    <template v-for="item in navigation" :key="item.name">
                        <Link
                            v-if="item.href"
                            :href="item.href"
                            :class="[
                                'group flex items-center space-x-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                                isActive(item.route)
                                    ? 'bg-white/20 text-white'
                                    : 'text-white/80 hover:bg-white/10 hover:text-white',
                            ]"
                        >
                            <component :is="item.icon" class="h-5 w-5 shrink-0" />
                            <span>{{ item.name }}</span>
                        </Link>
                        <div v-else-if="item.children" class="space-y-1">
                            <p class="px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-white/60">
                                {{ item.name }}
                            </p>
                            <Link
                                v-for="child in item.children"
                                :key="child.name"
                                :href="child.href"
                                :class="[
                                    'group flex items-center space-x-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    isActive(child.route)
                                        ? 'bg-white/20 text-white'
                                        : 'text-white/80 hover:bg-white/10 hover:text-white',
                                ]"
                            >
                                <component :is="child.icon" class="h-4 w-4 shrink-0" />
                                <span>{{ child.name }}</span>
                            </Link>
                        </div>
                    </template>
                </nav>

                <!-- User info in sidebar (mobile) -->
                <div class="border-t border-white/20 p-4 lg:hidden">
                    <div class="flex items-center space-x-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/20">
                            <User class="h-5 w-5 text-white" />
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-white">{{ user?.name }}</p>
                            <p class="text-xs text-white/70">{{ user?.email }}</p>
                            <span
                                v-if="user?.role"
                                class="mt-1 inline-block rounded px-2 py-0.5 text-[10px] font-medium text-white/90"
                                :class="{
                                    'bg-purple-500/80': user.role === 'super_admin',
                                    'bg-blue-500/80': user.role === 'partner',
                                    'bg-green-500/80': user.role === 'mda',
                                    'bg-yellow-500/80': user.role === 'commissioner',
                                    'bg-indigo-500/80': user.role === 'desk_officer',
                                    'bg-red-500/80': user.role === 'security',
                                    'bg-gray-500/80': user.role === 'justice',
                                }"
                            >
                                {{ getRoleDisplayName(user.role) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <div class="lg:pl-64">
            <!-- Top navbar -->
            <div class="sticky top-0 z-30 flex h-16 items-center justify-between bg-white px-4 shadow-sm lg:px-6">
                <!-- Mobile menu button -->
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="text-gray-500 hover:text-gray-700 lg:hidden"
                >
                    <Menu class="h-6 w-6" />
                </button>

                <!-- Page title (optional) -->
                <div class="flex-1 lg:flex-none"></div>

                <!-- Notifications -->
                <HeadlessMenu as="div" class="relative mr-2" v-slot="{ open }">
                    <HeadlessMenuButton class="relative rounded-lg p-2 text-gray-600 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-[#003366] focus:ring-offset-2">
                        <Bell class="h-5 w-5" aria-hidden="true" />
                        <span v-if="page.props.auth?.unread_notifications_count > 0" class="absolute -top-0.5 -right-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white">
                            {{ page.props.auth.unread_notifications_count > 9 ? '9+' : page.props.auth.unread_notifications_count }}
                        </span>
                    </HeadlessMenuButton>
                    <Transition
                        enter-active-class="transition ease-out duration-100"
                        enter-from-class="transform opacity-0 scale-95"
                        enter-to-class="transform opacity-100 scale-100"
                        leave-active-class="transition ease-in duration-75"
                        leave-from-class="transform opacity-100 scale-100"
                        leave-to-class="transform opacity-0 scale-95"
                    >
                        <HeadlessMenuItems class="absolute right-0 mt-2 w-72 origin-top-right rounded-lg bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none">
                            <div class="px-4 py-2 border-b border-gray-100 flex justify-between items-center">
                                <span class="text-sm font-semibold text-gray-900">Notifications</span>
                                <Link v-if="page.props.auth?.recent_notifications?.length" :href="route('notifications.index')" class="text-xs font-medium text-[#003366] hover:text-[#00509e]">View all</Link>
                            </div>
                            <template v-if="page.props.auth?.recent_notifications?.length">
                                <HeadlessMenuItem v-for="n in page.props.auth.recent_notifications" :key="n.id" v-slot="{ active }">
                                    <Link
                                        :href="n.data?.url || route('notifications.index')"
                                        :class="['block px-4 py-2 text-sm', active ? 'bg-gray-50' : '', !n.read_at ? 'font-medium text-gray-900' : 'text-gray-600']"
                                    >
                                        {{ n.data?.message || n.data?.activity_title || 'Notification' }}
                                    </Link>
                                </HeadlessMenuItem>
                            </template>
                            <p v-else class="px-4 py-3 text-sm text-gray-500">No notifications</p>
                        </HeadlessMenuItems>
                    </Transition>
                </HeadlessMenu>

                <!-- User menu -->
                <HeadlessMenu as="div" class="relative" v-slot="{ open }">
                    <HeadlessMenuButton
                        class="flex items-center space-x-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-[#003366] focus:ring-offset-2"
                    >
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#eef4ff]">
                            <User class="h-4 w-4 text-[#003366]" />
                        </div>
                        <div class="hidden md:block text-left">
                            <span class="block">{{ user?.name }}</span>
                            <span
                                v-if="user?.role"
                                class="text-xs font-normal text-gray-500"
                            >
                                {{ getRoleDisplayName(user.role) }}
                            </span>
                        </div>
                        <ChevronDown
                            :class="[
                                'h-4 w-4 text-gray-500 transition-transform',
                                open ? 'rotate-180' : '',
                            ]"
                        />
                    </HeadlessMenuButton>

                    <Transition
                        enter-active-class="transition ease-out duration-100"
                        enter-from-class="transform opacity-0 scale-95"
                        enter-to-class="transform opacity-100 scale-100"
                        leave-active-class="transition ease-in duration-75"
                        leave-from-class="transform opacity-100 scale-100"
                        leave-to-class="transform opacity-0 scale-95"
                    >
                        <HeadlessMenuItems
                            class="absolute right-0 mt-2 w-56 origin-top-right rounded-lg bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none"
                        >
                            <div class="border-b border-gray-100 px-4 py-2">
                                <p class="text-sm font-medium text-gray-900">{{ user?.name }}</p>
                                <p class="text-xs text-gray-500">{{ user?.email }}</p>
                                <span
                                    v-if="user?.role"
                                    class="mt-1 inline-flex rounded px-2 py-0.5 text-xs font-medium"
                                    :class="getRoleBadgeClass(user.role)"
                                >
                                    {{ getRoleDisplayName(user.role) }}
                                </span>
                            </div>
                            <HeadlessMenuItem v-slot="{ active }">
                                <Link
                                    :href="route('profile.edit')"
                                    :class="[
                                        'flex items-center space-x-2 px-4 py-2 text-sm',
                                        active ? 'bg-gray-100 text-gray-900' : 'text-gray-700',
                                    ]"
                                >
                                    <User class="h-4 w-4" />
                                    <span>Profile</span>
                                </Link>
                            </HeadlessMenuItem>
                            <HeadlessMenuItem v-if="isPartner()" v-slot="{ active }">
                                <Link
                                    :href="route('partner.profile.show')"
                                    :class="[
                                        'flex items-center space-x-2 px-4 py-2 text-sm',
                                        active ? 'bg-gray-100 text-gray-900' : 'text-gray-700',
                                    ]"
                                >
                                    <Building2 class="h-4 w-4" />
                                    <span>Partner Profile</span>
                                </Link>
                            </HeadlessMenuItem>
                            <HeadlessMenuItem v-slot="{ active }">
                                <button
                                    type="button"
                                    class="flex w-full items-center space-x-2 px-4 py-2 text-sm text-left"
                                    :class="active ? 'bg-gray-100 text-gray-900' : 'text-gray-700'"
                                    @click="router.visit('/settings')"
                                >
                                    <Settings class="h-4 w-4 shrink-0" />
                                    <span>Settings</span>
                                </button>
                            </HeadlessMenuItem>
                            <div class="border-t border-gray-100"></div>
                            <HeadlessMenuItem v-slot="{ active }">
                                <button
                                    @click="handleLogout"
                                    :class="[
                                        'flex w-full items-center space-x-2 px-4 py-2 text-sm',
                                        active ? 'bg-gray-100 text-gray-900' : 'text-gray-700',
                                    ]"
                                >
                                    <LogOut class="h-4 w-4" />
                                    <span>Logout</span>
                                </button>
                            </HeadlessMenuItem>
                        </HeadlessMenuItems>
                    </Transition>
                </HeadlessMenu>
            </div>

            <!-- Page header slot -->
            <header v-if="$slots.header" class="bg-white shadow-sm">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Flash messages -->
            <div v-if="page.props.flash?.success || page.props.flash?.error || page.props.flash?.warning || page.props.flash?.info" class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-4">
                <div
                    v-if="page.props.flash.success"
                    class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800"
                    role="alert"
                >
                    {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash.error"
                    class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
                    role="alert"
                >
                    {{ page.props.flash.error }}
                </div>
                <div
                    v-if="page.props.flash.warning"
                    class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800"
                    role="alert"
                >
                    {{ page.props.flash.warning }}
                </div>
                <div
                    v-if="page.props.flash.info"
                    class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-800"
                    role="alert"
                >
                    {{ page.props.flash.info }}
                </div>
            </div>

            <!-- Page content -->
            <main class="py-6">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
