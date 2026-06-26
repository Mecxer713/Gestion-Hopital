<?php

$dir = __DIR__ . '/database/migrations/';
$files = scandir($dir);

$schemas = [
    'agents' => "\$table->id();
            \$table->date('dateCreation');
            \$table->string('noms');
            \$table->string('telephone');
            \$table->string('adresse');
            \$table->string('categorie');
            \$table->string('qualification');
            \$table->string('etatcivil');
            \$table->integer('nombreEnfant')->default(0);
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",
            
    'corp_medicals' => "\$table->id();
            \$table->string('noms');
            \$table->string('telephone');
            \$table->string('adresse');
            \$table->string('categorie');
            \$table->string('qualification');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'patients' => "\$table->id();
            \$table->string('nom_pat');
            \$table->string('age_pat');
            \$table->string('adresse_pat');
            \$table->string('tel_pat');
            \$table->string('type_pat');
            \$table->string('entreprise')->nullable();
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'fiches' => "\$table->id();
            \$table->string('numF')->unique();
            \$table->date('dateCreation');
            \$table->string('nomComplet');
            \$table->integer('age');
            \$table->string('adresse');
            \$table->double('poids');
            \$table->double('temperature');
            \$table->float('taille');
            \$table->integer('numP');
            \$table->foreignId('company_id')->constrained();
            \$table->boolean('etat')->default(false);
            \$table->timestamps();",

    'consultations' => "\$table->id();
            \$table->string('numF');
            \$table->date('dateCreation');
            \$table->string('nomComplet');
            \$table->integer('age');
            \$table->string('adresse');
            \$table->string('poids');
            \$table->string('temperature');
            \$table->float('taille');
            \$table->string('observation');
            \$table->dateTime('dateProchaine');
            \$table->integer('numP');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'ordonnances' => "\$table->id();
            \$table->string('num_ordonnance')->unique();
            \$table->string('nom_malade');
            \$table->integer('age');
            \$table->string('sexe');
            \$table->integer('poids');
            \$table->string('datedes');
            \$table->string('nom_medecin');
            \$table->string('medicaments');
            \$table->string('prix_tot');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'plannings' => "\$table->id();
            \$table->string('numF');
            \$table->string('nomComplet');
            \$table->date('dateC');
            \$table->string('heure');
            \$table->foreignId('company_id')->constrained();
            \$table->boolean('etat')->default(false);
            \$table->timestamps();",

    'produits' => "\$table->id();
            \$table->string('id_prod')->unique();
            \$table->string('designation_prod');
            \$table->string('unite_mesure');
            \$table->string('prix_unitaire');
            \$table->string('quantite');
            \$table->string('date_expiration');
            \$table->string('nom_fournisseur');
            \$table->string('localisation');
            \$table->string('seuil_min');
            \$table->string('seuil_max');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'commandes' => "\$table->id();
            \$table->string('num_cmd');
            \$table->date('date_creation');
            \$table->string('num_produit');
            \$table->string('nom_produit');
            \$table->integer('prix_unit');
            \$table->string('qte');
            \$table->string('unite_mesure');
            \$table->string('prix_total');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'receptions' => "\$table->id();
            \$table->integer('num_reception');
            \$table->string('num_produit');
            \$table->string('nom_produit');
            \$table->string('qte_commande');
            \$table->string('qte_receptionne');
            \$table->string('unite_mesure');
            \$table->string('prix_total');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'fournisseurs' => "\$table->id();
            \$table->date('dateCreation');
            \$table->string('nom_four');
            \$table->string('adresse');
            \$table->string('telephone');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'chambres' => "\$table->id();
            \$table->string('localisation');
            \$table->integer('numero');
            \$table->integer('capacite');
            \$table->foreignId('company_id')->constrained();
            \$table->boolean('etat')->default(false);
            \$table->timestamps();",

    'hebergements' => "\$table->id();
            \$table->date('dateCreation');
            \$table->string('numF');
            \$table->string('nomComplet');
            \$table->string('numero');
            \$table->string('localisation');
            \$table->string('motif');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'entreprises' => "\$table->id();
            \$table->string('nom_entrep');
            \$table->string('telephone');
            \$table->string('adresse');
            \$table->foreignId('company_id')->constrained();
            \$table->timestamps();",

    'abonnes' => "\$table->id();
            \$table->date('dateCreation');
            \$table->integer('nombreAbonne');
            \$table->string('mode_paiem');
            \$table->string('taux_reduc');
            \$table->string('id_entrep');
            \$table->foreignId('company_id')->constrained();
            \$table->boolean('etat')->default(false);
            \$table->timestamps();",

    'proprietaites' => "\$table->id();
            \$table->date('dateCreation');
            \$table->string('nom_firme');
            \$table->string('adresse');
            \$table->string('telephone');
            \$table->string('logo');
            \$table->timestamps();",
];

foreach ($files as $file) {
    if (strpos($file, '.php') === false) continue;
    
    foreach ($schemas as $tableName => $schema) {
        if (strpos($file, 'create_' . $tableName . '_table') !== false) {
            $path = $dir . $file;
            $content = file_get_contents($path);
            $content = preg_replace('/Schema::create\(\'' . $tableName . '\', function \(Blueprint \$table\) \{(.*?)\}\);/s', "Schema::create('" . $tableName . "', function (Blueprint \$table) {\n            " . $schema . "\n        });", $content);
            file_put_contents($path, $content);
            echo "Updated: $file\n";
        }
    }
}
