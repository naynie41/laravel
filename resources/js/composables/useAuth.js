import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export default function useAuth() {
    const page = usePage();
    const user = computed(() => page.props.auth?.user);

    const isAdmin = () => user.value?.role === 'super_admin';
    const isCoordinator = () => ['coordinator', 'super_admin'].includes(user.value?.role);
    const isPartner = () => user.value?.role === 'partner';
    const isMda = () => user.value?.role === 'mda';
    const isDeskOfficer = () => user.value?.role === 'desk_officer';

    return {
        isAdmin,
        isCoordinator,
        isPartner,
        isMda,
        isDeskOfficer,
        user,
    };
}
