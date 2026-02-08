<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    activePartners: Number,
    totalPartners: Number,
    newPartners: Number,
    topPartners: Array,
    sectorsByActivity: Array,
    latestAssessments: Array,
    ongoingAssessments: Array,
    upcomingAssessments: Array,
    latestActivities: Array,
    plannedActivities: Array,
    activitiesByStatus: Object,
    completedActivities: Number,
    submissionPercentage: Number,
    submittedCount: Number,
    pendingCount: Number,
    overdueCount: Number,
    latestReportDate: String,
    totalBeneficiaries: String,
    recentAlerts: Array,
    mapActivitiesCount: Number,
    canLogin: Boolean,
    canRegister: Boolean,
});

const latestAssessmentSectors = computed(() => {
    return props.latestAssessments.length > 0 
        ? props.latestAssessments.slice(0, 5).join(', ') 
        : 'Multi-Sector, Health, WASH, Nutrition, Protection';
});

const ongoingAssessmentSectors = computed(() => {
    return props.ongoingAssessments.length > 0
        ? props.ongoingAssessments.slice(0, 3).join(', ')
        : 'Food Security, Education, IDP Profiling';
});

const upcomingAssessmentDates = computed(() => {
    if (props.upcomingAssessments.length === 0) return 'April–May Planned Assessments';
    const dates = props.upcomingAssessments.map(a => {
        const date = new Date(a.assessment_date);
        return date.toLocaleDateString('en-US', { month: 'long' });
    });
    const unique = [...new Set(dates)];
    return unique.join('–') + ' Planned Assessments';
});

const latestActivitySectors = computed(() => {
    return props.latestActivities.length > 0
        ? props.latestActivities.slice(0, 4).join(', ')
        : 'NFI, Health, Nutrition, WASH';
});

const plannedActivitySectors = computed(() => {
    return props.plannedActivities.length > 0
        ? props.plannedActivities.slice(0, 3).join(', ')
        : 'Food, Education, Livelihoods';
});
</script>

<template>
    <Head title="Humanitarian Information Management System" />
    
    <div class="min-h-screen bg-[#f5f7fb]">
        <!-- Header -->
        <header class="bg-gradient-to-br from-[#003366] to-[#00509e] text-white py-20 px-5 text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">
                Humanitarian Information Management System
            </h1>
            <p class="max-w-4xl mx-auto text-lg md:text-xl opacity-95">
                A centralized platform supporting coordination, assessments, activity tracking,
                reporting, and data-driven decision-making for UN Agencies, INGOs, MDAs, and NGOs.
            </p>
        </header>

        <div class="max-w-7xl mx-auto px-5 py-12">
            <!-- Map Section -->
            <div class="mb-16">
                <h2 class="text-3xl font-semibold text-[#003366] mb-6 relative">
                    Map-Based Activity View
                    <span class="absolute bottom-0 left-0 w-16 h-1 bg-[#00509e] rounded mt-2"></span>
                </h2>
                <div class="bg-[#eef4ff] border-l-4 border-[#00509e] rounded-2xl p-8 shadow-lg hover:shadow-xl transition-shadow">
                    <h3 class="text-2xl font-semibold text-[#00509e] mb-3">Live Activity & Assessment Map</h3>
                    <p class="text-gray-700 mb-5">Real-time visualization of partner presence, assessments, and interventions across LGAs and states.</p>
                    <div class="h-72 rounded-xl bg-gradient-to-br from-[#dfe9f3] to-[#f3f6fa] flex items-center justify-center font-semibold text-[#003366]">
                        Interactive Map ({{ mapActivitiesCount }} Activities • Assessments • Partners)
                    </div>
                </div>
            </div>

            <!-- Coordination & Partner Overview -->
            <div class="mb-16">
                <h2 class="text-3xl font-semibold text-[#003366] mb-6 relative">
                    Coordination & Partner Overview
                    <span class="absolute bottom-0 left-0 w-16 h-1 bg-[#00509e] rounded mt-2"></span>
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all hover:-translate-y-2">
                        <h3 class="text-xl font-semibold text-[#00509e] mb-4">Partner Management</h3>
                        <ul class="space-y-2 text-gray-700 list-disc list-inside">
                            <li>Active Partners: <strong>{{ activePartners }}</strong></li>
                            <li>Total Partners: <strong>{{ totalPartners }}</strong></li>
                            <li>Newly Registered (Last Month): <strong>{{ newPartners }}</strong></li>
                            <li v-if="topPartners.length > 0">
                                Top Implementing Partners:
                                <ul class="list-disc list-inside ml-4 mt-1">
                                    <li v-for="partner in topPartners.slice(0, 3)" :key="partner.name">
                                        {{ partner.name }} ({{ partner.activities_count }} activities)
                                    </li>
                                </ul>
                            </li>
                            <li>Partner Presence by LGA & State</li>
                        </ul>
                    </div>

                    <div class="bg-[#eef4ff] border-l-4 border-[#00509e] rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all hover:-translate-y-2">
                        <h3 class="text-xl font-semibold text-[#00509e] mb-4">Sector Coverage</h3>
                        <ul class="space-y-2 text-gray-700 list-disc list-inside">
                            <li>Sectors with Highest Implementation:</li>
                            <ul class="list-disc list-inside ml-4 mt-2">
                                <li v-for="sector in sectorsByActivity.slice(0, 5)" :key="sector.name">
                                    {{ sector.name }} ({{ sector.count }} activities)
                                </li>
                                <li v-if="sectorsByActivity.length === 0">No sectors available</li>
                            </ul>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Assessments & Activities -->
            <div class="mb-16">
                <h2 class="text-3xl font-semibold text-[#003366] mb-6 relative">
                    Assessments & Activities
                    <span class="absolute bottom-0 left-0 w-16 h-1 bg-[#00509e] rounded mt-2"></span>
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all hover:-translate-y-2">
                        <h3 class="text-xl font-semibold text-[#00509e] mb-4">Assessments</h3>
                        <ul class="space-y-2 text-gray-700 list-disc list-inside">
                            <li><strong>Latest:</strong> {{ latestAssessmentSectors }}</li>
                            <li><strong>Ongoing:</strong> {{ ongoingAssessmentSectors }}</li>
                            <li><strong>Calendar:</strong> {{ upcomingAssessmentDates }}</li>
                        </ul>
                    </div>

                    <div class="bg-[#eef4ff] border-l-4 border-[#00509e] rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all hover:-translate-y-2">
                        <h3 class="text-xl font-semibold text-[#00509e] mb-4">Activities</h3>
                        <ul class="space-y-2 text-gray-700 list-disc list-inside">
                            <li><strong>Latest:</strong> {{ latestActivitySectors }}</li>
                            <li><strong>Planned:</strong> {{ plannedActivitySectors }}</li>
                            <li><strong>Progress:</strong> 
                                Ongoing: {{ activitiesByStatus?.ongoing || 0 }}, 
                                Completed: {{ completedActivities }}
                            </li>
                            <li><strong>Completed:</strong> {{ completedActivities }} Emergency & Recovery Interventions</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Reporting & Dashboards -->
            <div class="mb-16">
                <h2 class="text-3xl font-semibold text-[#003366] mb-6 relative">
                    Reporting & Dashboards
                    <span class="absolute bottom-0 left-0 w-16 h-1 bg-[#00509e] rounded mt-2"></span>
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-[#eef4ff] border-l-4 border-[#00509e] rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all hover:-translate-y-2">
                        <h3 class="text-xl font-semibold text-[#00509e] mb-4">Reporting</h3>
                        <ul class="space-y-2 text-gray-700 list-disc list-inside">
                            <li>Q{{ Math.ceil(new Date().getMonth() / 3) }} {{ new Date().getFullYear() }} Reporting: <strong>{{ submissionPercentage }}% Submitted</strong></li>
                            <li>Partners: {{ submittedCount }} Submitted • {{ pendingCount }} Pending • {{ overdueCount }} Overdue</li>
                            <li v-if="latestReportDate">Latest SitRep: <span class="font-semibold text-[#003366]">{{ latestReportDate }}</span></li>
                            <li v-else>Latest SitRep: <span class="font-semibold text-[#003366]">No reports yet</span></li>
                        </ul>
                    </div>

                    <div class="bg-white rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all hover:-translate-y-2">
                        <h3 class="text-xl font-semibold text-[#00509e] mb-4">Analytics & Power BI</h3>
                        <ul class="space-y-2 text-gray-700 list-disc list-inside">
                            <li>Active Dashboards: <strong>{{ sectorsByActivity.length }}</strong></li>
                            <li><strong>{{ totalBeneficiaries }}</strong> Beneficiaries Reached</li>
                            <li>Health & Nutrition Response +18%</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Security Updates -->
            <div class="mb-16">
                <h2 class="text-3xl font-semibold text-[#003366] mb-6 relative">
                    Security Updates
                    <span class="absolute bottom-0 left-0 w-16 h-1 bg-[#00509e] rounded mt-2"></span>
                </h2>
                <div class="bg-[#eef4ff] border-l-4 border-[#00509e] rounded-2xl p-8 shadow-lg hover:shadow-xl transition-all hover:-translate-y-2">
                    <h3 class="text-xl font-semibold text-[#00509e] mb-4">Recent Alerts</h3>
                    <ul class="space-y-2 text-gray-700 list-disc list-inside">
                        <li v-for="alert in recentAlerts" :key="alert.date">
                            <span class="font-semibold text-[#003366]">{{ alert.date }}:</span> {{ alert.title }}
                        </li>
                        <li v-if="recentAlerts.length === 0">
                            <span class="font-semibold text-[#003366]">No recent alerts</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- CTA -->
            <div class="text-center my-16">
                <Link 
                    v-if="canLogin"
                    :href="route('login')" 
                    class="inline-block bg-[#00509e] hover:bg-[#003366] text-white px-10 py-4 rounded-full font-semibold text-lg transition-colors"
                >
                    Access Dashboard
                </Link>
                <Link 
                    v-else-if="canRegister"
                    :href="route('register')" 
                    class="inline-block bg-[#00509e] hover:bg-[#003366] text-white px-10 py-4 rounded-full font-semibold text-lg transition-colors"
                >
                    Get Started
                </Link>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-[#003366] text-white text-center py-8 px-5">
            <p class="text-sm">
                © {{ new Date().getFullYear() }} Humanitarian Information Management System | Coordination • Accountability • Impact
            </p>
        </footer>
    </div>
</template>