<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Usuarios de prueba con contraseñas conocidas: nunca en producción.
        if (app()->isProduction()) {
            throw new RuntimeException('DatabaseSeeder crea usuarios de prueba y no se puede correr en producción.');
        }

        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
        ]);

        $posts = [
            'maria.gonzalez' => [
                ['nombre' => 'Receta de pastel de choclo', 'descripcion' => 'Paso a paso para preparar un pastel de choclo tradicional con pino de carne, pollo y aceitunas.'],
                ['nombre' => 'Ruta por Valparaíso', 'descripcion' => 'Recorrido a pie por los cerros Alegre y Concepción, con miradores, ascensores y cafés recomendados.'],
            ],
            'juan.perez' => [
                ['nombre' => 'Introducción a Laravel', 'descripcion' => 'Conceptos básicos de rutas, controladores, Eloquent y migraciones para empezar un proyecto desde cero.'],
                ['nombre' => 'Consejos para estudiar programación', 'descripcion' => 'Hábitos que me ayudaron a avanzar: practicar a diario, leer código ajeno y construir proyectos pequeños.'],
            ],
            'camila.soto' => [
                ['nombre' => 'Mi primer huerto urbano', 'descripcion' => 'Cómo armé un huerto en el balcón con cajones reciclados, lechugas, tomates cherry y albahaca.'],
            ],
            'valentina.munoz' => [
                ['nombre' => 'Viaje a San Pedro de Atacama', 'descripcion' => 'Itinerario de cinco días por el Valle de la Luna, las lagunas altiplánicas y los géiseres del Tatio.'],
                ['nombre' => 'Fotografía con el celular', 'descripcion' => 'Trucos simples de encuadre, luz natural y edición para sacar mejores fotos sin cámara profesional.'],
                ['nombre' => 'Cafeterías de Santiago', 'descripcion' => 'Mis cinco cafeterías favoritas en Providencia y Lastarria, con lo mejor de cada carta.'],
            ],
            'sebastian.diaz' => [
                ['nombre' => 'Armar un PC gamer económico', 'descripcion' => 'Selección de componentes con buen rendimiento por precio: procesador, tarjeta de video, RAM y fuente.'],
                ['nombre' => 'Git para principiantes', 'descripcion' => 'Comandos esenciales: clone, add, commit, push, pull y cómo resolver conflictos sin perder el trabajo.'],
            ],
            'fernanda.silva' => [
                ['nombre' => 'Rutina de ejercicios en casa', 'descripcion' => 'Entrenamiento de 30 minutos sin equipamiento para trabajar piernas, abdomen y brazos tres veces por semana.'],
                ['nombre' => 'Desayunos saludables', 'descripcion' => 'Ideas rápidas con avena, fruta y yogur para empezar el día con energía antes de ir a clases.'],
            ],
            'matias.contreras' => [
                ['nombre' => 'Trekking en Torres del Paine', 'descripcion' => 'Experiencia haciendo el circuito W: refugios, equipo necesario y cómo enfrentar el viento patagónico.'],
            ],
            'josefa.morales' => [
                ['nombre' => 'Aprender inglés con series', 'descripcion' => 'Método para mejorar la comprensión auditiva viendo series con subtítulos en inglés y anotando vocabulario.'],
                ['nombre' => 'Organizar el tiempo en la universidad', 'descripcion' => 'Cómo uso un calendario semanal y la técnica pomodoro para cumplir con entregas y pruebas.'],
            ],
            'tomas.araya' => [
                ['nombre' => 'Historia del ascensor Artillería', 'descripcion' => 'Datos curiosos sobre uno de los ascensores más antiguos de Valparaíso y la vista al puerto desde arriba.'],
                ['nombre' => 'Bases de datos relacionales', 'descripcion' => 'Explicación de claves primarias, foráneas y relaciones uno a muchos con ejemplos de usuarios y posts.'],
                ['nombre' => 'Mi setup para programar', 'descripcion' => 'Editor, extensiones, terminal y atajos de teclado que uso a diario para trabajar más rápido.'],
            ],
            'diego.rojas' => [
                ['nombre' => 'Asado para principiantes', 'descripcion' => 'Cómo prender el carbón, elegir los cortes y calcular las cantidades para un asado con amigos.'],
            ],
            'usuario' => [
                ['nombre' => 'Reseña: Cien años de soledad', 'descripcion' => 'Opinión sobre la novela de García Márquez, sus personajes y el realismo mágico de Macondo.'],
            ],
        ];

        foreach ($posts as $nombreUsuario => $lista) {
            $usuario = User::where('name', $nombreUsuario)->firstOrFail();

            foreach ($lista as $post) {
                $usuario->posts()->firstOrCreate(['nombre' => $post['nombre']], ['descripcion' => $post['descripcion']]);
            }
        }
    }
}
