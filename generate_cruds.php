<?php

$schemas = [
    'agents' => ['dateCreation', 'noms', 'telephone', 'adresse', 'categorie', 'qualification', 'etatcivil', 'nombreEnfant'],
    'produits' => ['id_prod', 'designation_prod', 'unite_mesure', 'prix_unitaire', 'quantite', 'date_expiration', 'nom_fournisseur', 'localisation', 'seuil_min', 'seuil_max'],
    'consultations' => ['numF', 'dateCreation', 'nomComplet', 'age', 'adresse', 'poids', 'temperature', 'taille', 'observation', 'dateProchaine', 'numP'],
    'commandes' => ['num_cmd', 'date_creation', 'num_produit', 'nom_produit', 'prix_unit', 'qte', 'unite_mesure', 'prix_total']
];

$models = [
    'agents' => 'Agent',
    'produits' => 'Produit',
    'consultations' => 'Consultation',
    'commandes' => 'Commande'
];

foreach ($schemas as $table => $fields) {
    $modelName = $models[$table];
    $controllerName = $modelName . 'Controller';
    $viewFolder = ucfirst($table);

    // 1. Generate Controller
    $controllerCode = "<?php\n\nnamespace App\Http\Controllers;\n\nuse App\Models\\$modelName;\nuse Illuminate\Http\Request;\nuse Inertia\Inertia;\n\nclass $controllerName extends Controller\n{\n";
    $controllerCode .= "    public function index()\n    {\n        \$items = $modelName::latest()->get();\n        return Inertia::render('$viewFolder/Index', ['items' => \$items]);\n    }\n\n";
    $controllerCode .= "    public function create()\n    {\n        return Inertia::render('$viewFolder/Create');\n    }\n\n";
    
    $validation = "";
    foreach($fields as $f) { $validation .= "            '$f' => 'required|string',\n"; }
    
    $controllerCode .= "    public function store(Request \$request)\n    {\n        \$validated = \$request->validate([\n$validation        ]);\n        $modelName::create(\$validated);\n        return redirect()->route('$table.index')->with('success', 'Créé avec succès.');\n    }\n\n";
    
    $controllerCode .= "    public function edit($modelName \$item)\n    {\n        return Inertia::render('$viewFolder/Edit', ['item' => \$item]);\n    }\n\n";
    
    $controllerCode .= "    public function update(Request \$request, $modelName \$item)\n    {\n        \$validated = \$request->validate([\n$validation        ]);\n        \$item->update(\$validated);\n        return redirect()->route('$table.index')->with('success', 'Mis à jour avec succès.');\n    }\n\n";
    
    $controllerCode .= "    public function destroy($modelName \$item)\n    {\n        \$item->delete();\n        return redirect()->route('$table.index')->with('success', 'Supprimé avec succès.');\n    }\n}\n";
    
    file_put_contents(__DIR__ . "/app/Http/Controllers/$controllerName.php", $controllerCode);
    
    // 2. Generate Views
    if (!is_dir(__DIR__ . "/resources/js/Pages/$viewFolder")) {
        mkdir(__DIR__ . "/resources/js/Pages/$viewFolder", 0777, true);
    }

    // Index.vue
    $thCode = "";
    $tdCode = "";
    foreach(array_slice($fields, 0, 4) as $f) {
        $thCode .= "                            <th class=\"px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider\">$f</th>\n";
        $tdCode .= "                            <td class=\"px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white\">{{ item.$f }}</td>\n";
    }

    $indexCode = <<<VUE
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ items: Array });
</script>
<template>
    <Head title="$viewFolder" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-2xl text-gray-800 dark:text-gray-200 leading-tight">Gestion des $viewFolder</h2>
                <Link :href="route('$table.create')" class="px-4 py-2 bg-indigo-600 text-white rounded-xl shadow">Nouveau</Link>
            </div>
        </template>
        <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/50">
                        <tr>
$thCode
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="item in items" :key="item.id">
$tdCode
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="route('$table.edit', item.id)" class="text-indigo-600 mr-4">Modifier</Link>
                                <Link :href="route('$table.destroy', item.id)" method="delete" as="button" class="text-red-600">Supprimer</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
VUE;
    file_put_contents(__DIR__ . "/resources/js/Pages/$viewFolder/Index.vue", $indexCode);

    // Create.vue
    $formFields = "";
    $formState = "";
    foreach($fields as $f) {
        $formState .= "    $f: '',\n";
        $formFields .= <<<HTML
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">$f</label>
                            <input v-model="form.$f" type="text" class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md dark:bg-gray-700 dark:text-white" required>
                        </div>

HTML;
    }

    $createCode = <<<VUE
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
const form = useForm({
$formState
});
const submit = () => { form.post(route('$table.store')); };
</script>
<template>
    <Head title="Nouveau $modelName" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-2xl text-gray-800 dark:text-gray-200 leading-tight">Nouveau $modelName</h2>
        </template>
        <div class="max-w-3xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                <form @submit.prevent="submit" class="grid grid-cols-1 gap-6 sm:grid-cols-2">
$formFields
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
VUE;
    file_put_contents(__DIR__ . "/resources/js/Pages/$viewFolder/Create.vue", $createCode);

    // Edit.vue
    $formStateEdit = "";
    foreach($fields as $f) {
        $formStateEdit .= "    $f: props.item.$f,\n";
    }

    $editCode = <<<VUE
<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
const props = defineProps({ item: Object });
const form = useForm({
$formStateEdit
});
const submit = () => { form.put(route('$table.update', props.item.id)); };
</script>
<template>
    <Head title="Modifier $modelName" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-2xl text-gray-800 dark:text-gray-200 leading-tight">Modifier $modelName</h2>
        </template>
        <div class="max-w-3xl mx-auto py-10 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                <form @submit.prevent="submit" class="grid grid-cols-1 gap-6 sm:grid-cols-2">
$formFields
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md">Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
VUE;
    file_put_contents(__DIR__ . "/resources/js/Pages/$viewFolder/Edit.vue", $editCode);

    echo "Generated CRUD for $modelName\n";
}
