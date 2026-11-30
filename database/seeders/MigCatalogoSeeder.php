<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MigCatalogoSeeder extends Seeder
{
    /**
     * Catálogos del módulo de Migraciones.
     *
     * IMPORTANTE: las etiquetas de nacionalidad y tipo de documento son un
     * punto de partida basado en los tipos documentales estándar peruanos y
     * en la lista de nacionalidades ya usada en el check-in del hostal. NO
     * han sido verificadas carácter por carácter contra el <select> real del
     * portal SIGRHE (https://registrohuespedes.migraciones.gob.pe) — eso
     * requiere que un administrador abra el formulario y las compare
     * (ver config('migraciones.catalogos_verificados') y el aviso que
     * aparece en el panel mientras siga en false).
     */
    public function run(): void
    {
        $this->seedTiposDocumento();
        $this->seedNacionalidades();
    }

    private function seedTiposDocumento(): void
    {
        /* Son exactamente los seis del desplegable del portal SIGRHE,
           cotejados contra él el 21-10-2026:
             CE - CARNÉ DE EXTRANJERIA
             CPP - CARNÉ DE PERMISO TEMPORAL DE PERMANENCIA
             PTP - PERMISO TEMPORAL DE PERMANENCIA
             PAS - PASAPORTE
             CIP - CÉDULA IDENTIFICACIÓN PERSONAL
             CARNÉ DE IDENTIDAD EMITIDO POR EL MRE   (este va sin código delante)

           Había un séptimo, DNI_EXT («documento de identidad extranjero de la
           Comunidad Andina»), que NO existe en el portal: se quitó de aquí y se
           desactivó en la tabla. Para un boliviano el tipo correcto es CIP.
           No volver a añadirlo sin verlo en el desplegable. */
        $tipos = [
            ['codigo' => 'PAS',     'nombre' => 'Pasaporte',                                            'aplica_a' => 'TURISTA',   'regex' => '^[A-Z0-9]{5,15}$'],
            ['codigo' => 'CE',      'nombre' => 'Carné de Extranjería',                                 'aplica_a' => 'RESIDENTE', 'regex' => '^[0-9]{9}$'],
            ['codigo' => 'CPP',     'nombre' => 'Carné de Permiso Temporal de Permanencia',              'aplica_a' => 'RESIDENTE', 'regex' => '^[0-9]{9}$'],
            ['codigo' => 'PTP',     'nombre' => 'Permiso Temporal de Permanencia',                       'aplica_a' => 'RESIDENTE', 'regex' => '^[0-9]{9}$'],
            ['codigo' => 'CIP',     'nombre' => 'Cédula de Identificación Personal',                     'aplica_a' => 'TURISTA',   'regex' => '^[A-Z0-9\-]{5,20}$'],
            ['codigo' => 'MRE',     'nombre' => 'Carné de identidad emitido por el MRE',                 'aplica_a' => 'AMBOS',     'regex' => '^[A-Z0-9\-]{5,20}$'],
        ];

        foreach ($tipos as $t) {
            DB::table('mig_tipo_documento')->updateOrInsert(
                ['codigo' => $t['codigo']],
                [
                    'nombre'        => $t['nombre'],
                    'aplica_a'      => $t['aplica_a'],
                    'regex'         => $t['regex'],
                    'requiere_pais' => true,
                    'activo'        => true,
                ]
            );
        }
    }

    private function seedNacionalidades(): void
    {
        // iso3, nombre_es, etiqueta_portal. La convención (MAYÚSCULAS sin
        // tildes) quedó confirmada contra el portal el 21-10-2026: ALEMANIA,
        // ALBANIA y ANDORRA coinciden carácter por carácter.
        //
        // OJO: el portal no siempre usa el nombre español — escribe
        // AFGHANISTAN, no AFGANISTAN. Las etiquetas de aquí son una ayuda para
        // recepción, no una copia literal; el desplegable del portal tiene
        // buscador y es ahí donde se elige la opción buena.
        //
        // Esta lista es la semilla original (32 países). En producción la
        // tabla se amplió el 21-10-2026 a los 249 de la ISO 3166-1, porque
        // `nacionalidad_iso3` se valida contra ella y un huésped de un país que
        // no estuviera NO se podía registrar. Los nombres de esos 217 los
        // generó ICU (Locale::getDisplayRegion), no se teclearon.
        $paises = [
            ['ARG', 'Argentina', 'ARGENTINA'],
            ['BOL', 'Bolivia', 'BOLIVIA'],
            ['BRA', 'Brasil', 'BRASIL'],
            ['CHL', 'Chile', 'CHILE'],
            ['COL', 'Colombia', 'COLOMBIA'],
            ['CUB', 'Cuba', 'CUBA'],
            ['ECU', 'Ecuador', 'ECUADOR'],
            ['SLV', 'El Salvador', 'EL SALVADOR'],
            ['GTM', 'Guatemala', 'GUATEMALA'],
            ['HND', 'Honduras', 'HONDURAS'],
            ['MEX', 'México', 'MEXICO'],
            ['NIC', 'Nicaragua', 'NICARAGUA'],
            ['PAN', 'Panamá', 'PANAMA'],
            ['PRY', 'Paraguay', 'PARAGUAY'],
            ['DOM', 'República Dominicana', 'REPUBLICA DOMINICANA'],
            ['CRI', 'Costa Rica', 'COSTA RICA'],
            ['URY', 'Uruguay', 'URUGUAY'],
            ['VEN', 'Venezuela', 'VENEZUELA'],
            ['CAN', 'Canadá', 'CANADA'],
            ['USA', 'Estados Unidos', 'ESTADOS UNIDOS'],
            ['DEU', 'Alemania', 'ALEMANIA'],
            ['ESP', 'España', 'ESPAÑA'],
            ['FRA', 'Francia', 'FRANCIA'],
            ['ITA', 'Italia', 'ITALIA'],
            ['NLD', 'Países Bajos', 'PAISES BAJOS'],
            ['GBR', 'Reino Unido', 'REINO UNIDO'],
            ['CHE', 'Suiza', 'SUIZA'],
            ['AUS', 'Australia', 'AUSTRALIA'],
            ['CHN', 'China', 'CHINA'],
            ['KOR', 'Corea del Sur', 'COREA DEL SUR'],
            ['JPN', 'Japón', 'JAPON'],
            ['ISR', 'Israel', 'ISRAEL'],
        ];

        foreach ($paises as [$iso3, $nombreEs, $etiqueta]) {
            DB::table('mig_nacionalidad')->updateOrInsert(
                ['iso3' => $iso3],
                ['nombre_es' => $nombreEs, 'etiqueta_portal' => $etiqueta, 'activo' => true]
            );
        }
    }
}
