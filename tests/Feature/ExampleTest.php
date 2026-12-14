<?php

namespace Tests\Feature;

use App\Models\Etudiant;
use App\Models\Filiere;
use App\Models\Module;
use App\Models\Niveau;
use App\Models\Note;
use App\Models\Semestre;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Vérifie que toutes les pages et actions principales fonctionnent
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_connexion_et_redirection(): void
    {
        $this->get('/tableau-de-bord')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Connexion');
        $this->post('/login', ['email' => 'admin@uahb.sn', 'password' => 'faux'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'admin@uahb.sn', 'password' => 'Uahb@2026'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_toutes_les_pages_admin(): void
    {
        $admin = User::where('role', 'administrateur')->first();
        $s5 = Semestre::where('code', 'S5')->first();
        $module = Module::first();
        $etudiant = Etudiant::first();
        foreach ([
            '/tableau-de-bord', '/etudiants', '/etudiants/create', "/etudiants/{$etudiant->id}/edit", '/etudiants?recherche=FALL',
            '/organisation', "/organisation/modules/{$module->id}/modifier", '/importation', '/notes', "/notes?module_id={$module->id}",
            '/validation', '/validation?statut=tous', '/exports', "/exports/bulletins?semestre_id={$s5->id}",
            "/exports/bulletins?semestre_id={$s5->id}&etudiant_id={$etudiant->id}", "/exports/pv?semestre_id={$s5->id}",
            '/journal', '/utilisateurs', '/parametres',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $csv = $this->actingAs($admin)->get("/exports/csv?semestre_id={$s5->id}");
        $csv->assertOk();
        $this->assertStringContainsString('Matricule;Nom', $csv->streamedContent());
    }

    public function test_bulletin_contenu(): void
    {
        $admin = User::where('role', 'administrateur')->first();
        $s5 = Semestre::where('code', 'S5')->first();
        $r = $this->actingAs($admin)->get("/exports/bulletins?semestre_id={$s5->id}");
        $r->assertSee('BULLETIN DE NOTES')->assertSee('Algorithmique Avancée')->assertSee('Décision du jury');
        $this->actingAs($admin)->get("/exports/pv?semestre_id={$s5->id}")->assertSee('PROCÈS-VERBAL')->assertSee('Taux de réussite');
    }

    public function test_crud_etudiant(): void
    {
        $admin = User::where('role', 'administrateur')->first();
        $niveau_id = Niveau::where('code', 'L3')->value('id');
        $annee_id = \App\Models\AnneeAcademique::courante()->id;
        $donnees = [
            'matricule' => 'T-001',
            'prenom' => 'Test',
            'nom' => 'ETUDIANT',
            'niveau_id' => $niveau_id,
            'annee_academique_id' => $annee_id,
        ];
        $this->actingAs($admin)->post('/etudiants', $donnees)->assertSessionHasNoErrors()->assertRedirect(route('etudiants.index'));
        $e = Etudiant::where('matricule', 'T-001')->firstOrFail();
        $this->actingAs($admin)->put("/etudiants/{$e->id}", ['nom' => 'MODIFIE'] + $donnees)->assertRedirect(route('etudiants.index'));
        $this->assertSame('MODIFIE', $e->fresh()->nom);
        $this->actingAs($admin)->from(route('etudiants.create'))->post('/etudiants', $donnees)->assertSessionHasErrors('matricule');
        $this->actingAs($admin)->delete("/etudiants/{$e->id}");
        $this->assertNull(Etudiant::find($e->id));
    }

    public function test_workflow_notes(): void
    {
        $prof = User::where('role', 'enseignant')->first();
        $scol = User::where('role', 'scolarite')->first();
        $module = Module::where('code', 'INF-301')->first();
        $nouveau = Etudiant::create([
            'matricule' => 'W-1',
            'prenom' => 'Work',
            'nom' => 'FLOW',
            'niveau_id' => $module->semestre->niveau_id,
            'annee_academique_id' => \App\Models\AnneeAcademique::courante()->id,
        ]);

        // Saisie en brouillon puis soumission
        $this->actingAs($prof)->post('/notes', ['module_id' => $module->id, 'session' => 'normale', 'action' => 'brouillon',
            'notes' => [$nouveau->id => ['devoir' => '12', 'tp' => '14', 'cc' => '', 'examen' => '10']]])->assertSessionHasNoErrors();
        $note = Note::where('etudiant_id', $nouveau->id)->firstOrFail();
        $this->assertSame('brouillon', $note->statut);
        $this->assertEqualsWithDelta(11.2, (float) $note->moyenne, 0.001); // (13*0.4)+(10*0.6)

        $this->actingAs($prof)->post('/notes', ['module_id' => $module->id, 'session' => 'normale', 'action' => 'soumettre',
            'notes' => [$nouveau->id => ['devoir' => '12', 'tp' => '14', 'cc' => '', 'examen' => '25']]])->assertSessionHasErrors();
        $this->actingAs($prof)->post('/notes', ['module_id' => $module->id, 'session' => 'normale', 'action' => 'soumettre',
            'notes' => [$nouveau->id => ['devoir' => '12', 'tp' => '14', 'cc' => '', 'examen' => '10']]]);
        $this->assertSame('soumis', $note->fresh()->statut);

        // L'enseignant n'a pas accès à la validation
        $this->actingAs($prof)->get('/validation')->assertForbidden();

        // Rejet sans motif refusé, puis validation et verrouillage
        $this->actingAs($scol)->post('/validation', ['ids' => [$note->id], 'action' => 'rejeter'])->assertSessionHasErrors('motif');
        $this->actingAs($scol)->post('/validation', ['ids' => [$note->id], 'action' => 'valider']);
        $this->assertSame('valide', $note->fresh()->statut);
        $this->actingAs($scol)->post('/validation', ['ids' => [$note->id], 'action' => 'verrouiller']);
        $this->assertSame('verrouille', $note->fresh()->statut);

        // Une note verrouillée ne peut plus être modifiée
        $this->actingAs($prof)->post('/notes', ['module_id' => $module->id, 'session' => 'normale', 'action' => 'brouillon',
            'notes' => [$nouveau->id => ['examen' => '20']]]);
        $this->assertEquals(10, (float) $note->fresh()->note_examen);
        $this->assertDatabaseHas('journal_audit', ['action' => 'validation_verrouiller']);
    }

    public function test_import_scan(): void
    {
        Storage::fake('local');
        $prof = User::where('email', 'enseignant@uahb.sn')->first();
        $module = Module::where('responsable_id', $prof->id)->where('statut', 'actif')->first();
        $this->actingAs($prof)->post('/importation', ['module_id' => $module->id, 'session' => 'normale',
            'fichiers' => [UploadedFile::fake()->create('feuille.pdf', 200, 'application/pdf')]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('feuilles_notes', ['nom_fichier' => 'feuille.pdf', 'module_id' => $module->id]);
        $this->actingAs($prof)->get('/importation')->assertSee('feuille.pdf');
    }

    public function test_organisation_et_utilisateurs(): void
    {
        $admin = User::where('role', 'administrateur')->first();
        $this->actingAs($admin)->post('/organisation/departements', [
            'code' => 'TST',
            'nom' => 'Département Test',
        ])->assertSessionHasNoErrors();
        $semestre_s5 = Semestre::where('code', 'S5')
            ->whereHas('niveau', fn ($q) => $q->where('filiere_id', Filiere::where('code', 'GL')->value('id')))
            ->first();
        $this->actingAs($admin)->post('/organisation/modules', [
            'code' => 'TST-901',
            'intitule' => 'Module test',
            'filiere_id' => Filiere::where('code', 'GL')->value('id'),
            'semestre_id' => $semestre_s5->id,
            'coefficient' => 2,
            'credits' => 4,
            'statut' => 'actif',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('modules', ['code' => 'TST-901']);
        $this->actingAs($admin)->post('/utilisateurs', [
            'prenom' => 'Nouveau',
            'nom' => 'PROF',
            'email' => 'nouveau.prof@uahb.sn',
            'role' => 'enseignant',
            'password' => 'MotDePasse1',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => 'nouveau.prof@uahb.sn', 'password' => 'MotDePasse1'])->assertRedirect(route('dashboard'));
        $this->get('/utilisateurs')->assertForbidden();
    }

    public function test_profil_et_mot_de_passe(): void
    {
        $admin = User::where('role', 'administrateur')->first();
        $this->actingAs($admin)->put('/parametres', ['prenom' => 'Chef', 'nom' => 'ADMIN', 'email' => 'admin@uahb.sn'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put('/parametres/mot-de-passe', ['actuel' => 'faux', 'password' => 'Nouveau2026', 'password_confirmation' => 'Nouveau2026'])->assertSessionHasErrors('actuel');
        $this->actingAs($admin)->put('/parametres/mot-de-passe', ['actuel' => 'Uahb@2026', 'password' => 'Nouveau2026', 'password_confirmation' => 'Nouveau2026'])->assertSessionHasNoErrors();
    }

    public function test_protections_acces_et_404(): void
    {
        $enseignant = User::where('role', 'enseignant')->first();
        $admin = User::where('role', 'administrateur')->first();

        $this->get('/etudiants')->assertRedirect('/login');
        $this->actingAs($enseignant)->get('/etudiants')->assertForbidden();
        $this->actingAs($enseignant)->get('/utilisateurs')->assertForbidden();
        $this->actingAs($enseignant)->get('/journal')->assertForbidden();
        $this->actingAs($admin)->get('/etudiants/99999/edit')->assertNotFound();
        $this->actingAs($admin)->get('/organisation/modules/99999/modifier')->assertNotFound();
    }

    public function test_export_sans_parametre_revient_au_formulaire(): void
    {
        $admin = User::where('role', 'administrateur')->first();
        $this->actingAs($admin)
            ->get('/exports/bulletins')
            ->assertRedirect(route('exports.index'))
            ->assertSessionHasErrors('semestre_id');
        $this->actingAs($admin)
            ->get('/exports/pv')
            ->assertRedirect(route('exports.index'))
            ->assertSessionHasErrors('semestre_id');
    }

    public function test_module_filiere_semestre_incoherents(): void
    {
        $admin = User::where('role', 'administrateur')->first();
        $autre_filiere = Filiere::create([
            'departement_id' => 1,
            'code' => 'XX',
            'nom' => 'Filière test',
        ]);
        $semestre_gl = Semestre::where('code', 'S5')->first();

        $this->actingAs($admin)->from(route('organisation.index'))->post('/organisation/modules', [
            'code' => 'BAD-X',
            'intitule' => 'Incohérent',
            'filiere_id' => $autre_filiere->id,
            'semestre_id' => $semestre_gl->id,
            'coefficient' => 1,
            'credits' => 1,
            'statut' => 'actif',
        ])->assertSessionHasErrors('semestre_id');

        $this->assertDatabaseMissing('modules', ['code' => 'BAD-X']);
    }
}
