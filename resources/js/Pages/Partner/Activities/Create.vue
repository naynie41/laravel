<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    sectors: Array,
    states: Array,
    partners: Array,
    activityTypeFields: Object,
    activityTypes: Array,
    fundingStatuses: Array,
    securityLevels: Array,
});

const currentStep = ref(1);
const totalSteps = 5;

const form = useForm({
    title: '',
    description: '',
    sector_id: '',
    state_id: '',
    activity_type: 'emergency',
    start_date: '',
    end_date: '',
    status: 'planned',
    total_budget: '',
    funding_status: 'unfunded',
    security_level: 'low',
    latitude: '',
    longitude: '',
    location_description: '',
    is_collaborative: false,
    collaborator_ids: [],
    lga_ids: [],
    activity_plan: null,
    dynamic_data: {},
});

const selectedState = computed(() => props.states?.find(s => s.id == form.state_id));
const selectedLGAs = computed(() => selectedState.value?.lgas || []);

const dynamicFieldsForType = computed(() => {
    const fields = props.activityTypeFields?.[form.activity_type] || [];
    return Array.isArray(fields) ? fields : [];
});

const canProceed = computed(() => {
    switch (currentStep.value) {
        case 1: return form.title && form.sector_id && form.state_id && form.activity_type;
        case 2: return form.start_date && form.end_date && form.security_level;
        case 3: return true;
        case 4: return true;
        case 5: return true;
        default: return false;
    }
});

const nextStep = () => { if (currentStep.value < totalSteps && canProceed.value) currentStep.value++; };
const prevStep = () => { if (currentStep.value > 1) currentStep.value--; };

const toggleLGA = (id) => {
    const i = form.lga_ids.indexOf(id);
    if (i > -1) form.lga_ids.splice(i, 1);
    else form.lga_ids.push(id);
};

const toggleCollaborator = (id) => {
    const i = form.collaborator_ids.indexOf(id);
    if (i > -1) form.collaborator_ids.splice(i, 1);
    else form.collaborator_ids.push(id);
};

const submit = () => {
    form.post(route('partner.activities.store'), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Add New Activity" />

    <AuthenticatedLayout>
        <div class="py-6">
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-900">Add New Activity</h1>
                <p class="mt-1 text-sm text-gray-600">Register a new humanitarian activity for your organization</p>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Step indicator -->
                <div class="flex gap-2 mb-6">
                    <div
                        v-for="s in totalSteps"
                        :key="s"
                        class="h-2 flex-1 rounded"
                        :class="s <= currentStep ? 'bg-[#003366]' : 'bg-gray-200'"
                    />
                </div>

                <!-- Step 1: Basic Info -->
                <div v-show="currentStep === 1" class="bg-white rounded-lg shadow p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900">Basic Information</h2>
                    <div>
                        <InputLabel value="Title *" />
                        <TextInput v-model="form.title" class="mt-1 block w-full" required />
                        <InputError :message="form.errors.title" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel value="Description *" />
                        <textarea v-model="form.description" rows="4" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" required />
                        <InputError :message="form.errors.description" class="mt-1" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <InputLabel value="Sector *" />
                            <select v-model="form.sector_id" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" required>
                                <option value="">Select</option>
                                <option v-for="s in sectors" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                            <InputError :message="form.errors.sector_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel value="State *" />
                            <select v-model="form.state_id" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" required>
                                <option value="">Select</option>
                                <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
                            </select>
                            <InputError :message="form.errors.state_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel value="Activity Type *" />
                            <select v-model="form.activity_type" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" required>
                                <option v-for="t in activityTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                            </select>
                        </div>
                        <div>
                            <InputLabel value="Status *" />
                            <select v-model="form.status" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" required>
                                <option value="planned">Planned</option>
                                <option value="ongoing">Ongoing</option>
                                <option value="completed">Completed</option>
                                <option value="on_hold">On Hold</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="is_collab" v-model="form.is_collaborative" type="checkbox" class="rounded border-gray-300 text-[#003366] focus:ring-[#003366]" />
                        <InputLabel for="is_collab" value="This is a collaborative activity" class="!mb-0" />
                    </div>
                </div>

                <!-- Step 2: Location & Dates -->
                <div v-show="currentStep === 2" class="bg-white rounded-lg shadow p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900">Location & Timing</h2>
                    <div v-if="selectedLGAs.length" class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        <label v-for="lga in selectedLGAs" :key="lga.id" class="flex items-center gap-2 rounded border p-2 cursor-pointer hover:bg-gray-50">
                            <input type="checkbox" :checked="form.lga_ids.includes(lga.id)" @change="toggleLGA(lga.id)" class="rounded border-gray-300 text-[#003366] focus:ring-[#003366]" />
                            <span class="text-sm">{{ lga.name }}</span>
                        </label>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <InputLabel value="Start Date *" />
                            <TextInput v-model="form.start_date" type="date" class="mt-1 block w-full" required />
                            <InputError :message="form.errors.start_date" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel value="End Date *" />
                            <TextInput v-model="form.end_date" type="date" :min="form.start_date" class="mt-1 block w-full" required />
                            <InputError :message="form.errors.end_date" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel value="Security Level *" />
                            <select v-model="form.security_level" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" required>
                                <option v-for="l in securityLevels" :key="l.value" :value="l.value">{{ l.label }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <InputLabel value="Location Description" />
                        <textarea v-model="form.location_description" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" />
                    </div>
                </div>

                <!-- Step 3: Budget & Collaborators -->
                <div v-show="currentStep === 3" class="bg-white rounded-lg shadow p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900">Budget & Funding</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <InputLabel value="Total Budget (₦)" />
                            <TextInput v-model="form.total_budget" type="number" min="0" step="1" class="mt-1 block w-full" placeholder="0" />
                            <InputError :message="form.errors.total_budget" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel value="Funding Status" />
                            <select v-model="form.funding_status" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm">
                                <option v-for="f in fundingStatuses" :key="f.value" :value="f.value">{{ f.label }}</option>
                            </select>
                        </div>
                    </div>
                    <div v-if="form.is_collaborative && partners?.length" class="mt-4">
                        <InputLabel value="Collaborating Partners" />
                        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-2">
                            <label v-for="p in partners" :key="p.id" class="flex items-center gap-2 rounded border p-2 cursor-pointer hover:bg-gray-50">
                                <input type="checkbox" :checked="form.collaborator_ids.includes(p.id)" @change="toggleCollaborator(p.id)" class="rounded border-gray-300 text-[#003366] focus:ring-[#003366]" />
                                <span class="text-sm">{{ p.name }} {{ p.acronym ? `(${p.acronym})` : '' }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Step 4: Dynamic fields by activity type -->
                <div v-show="currentStep === 4" class="bg-white rounded-lg shadow p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900">Additional Details</h2>
                    <div v-for="field in dynamicFieldsForType" :key="field.field_name" class="grid grid-cols-1 md:grid-cols-2">
                        <InputLabel :value="field.field_label + (field.is_required ? ' *' : '')" />
                        <div class="mt-1">
                            <template v-if="field.field_type === 'textarea'">
                                <textarea v-model="form.dynamic_data[field.field_name]" :required="field.is_required" rows="3" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm" />
                            </template>
                            <template v-else-if="field.field_type === 'select'">
                                <select v-model="form.dynamic_data[field.field_name]" :required="field.is_required" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-[#003366] focus:ring-[#003366] sm:text-sm">
                                    <option value="">Select</option>
                                    <option v-for="opt in (field.field_options || [])" :key="opt" :value="opt">{{ String(opt).replace(/_/g, ' ') }}</option>
                                </select>
                            </template>
                            <template v-else>
                                <TextInput v-model="form.dynamic_data[field.field_name]" :type="field.field_type === 'number' ? 'number' : 'text'" class="block w-full" :required="field.is_required" />
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Step 5: Documents & Review -->
                <div v-show="currentStep === 5" class="bg-white rounded-lg shadow p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-gray-900">Documents & Submit</h2>
                    <div>
                        <InputLabel value="Activity Plan (PDF/DOC, max 10MB)" />
                        <input type="file" accept=".pdf,.doc,.docx" @change="(e) => form.activity_plan = e.target.files?.[0] || null" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded file:border-0 file:bg-[#003366] file:px-4 file:py-2 file:text-white file:font-semibold hover:file:bg-[#00509e]" />
                        <InputError :message="form.errors.activity_plan" class="mt-1" />
                    </div>
                    <p class="text-sm text-gray-600">Review your entries and click Save Activity below.</p>
                </div>

                <!-- Navigation -->
                <div class="flex justify-between border-t pt-4">
                    <SecondaryButton v-if="currentStep > 1" type="button" @click="prevStep">Previous</SecondaryButton>
                    <div v-else />
                    <div class="flex gap-2">
                        <Link v-if="currentStep < totalSteps" :href="route('partner.activities.index')" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Cancel</Link>
                        <PrimaryButton v-if="currentStep < totalSteps" type="button" :disabled="!canProceed" @click="nextStep">Next</PrimaryButton>
                        <PrimaryButton v-else type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Saving...' : 'Save Activity' }}
                        </PrimaryButton>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
