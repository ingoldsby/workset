<?php

namespace Database\Seeders;

use App\Enums\EquipmentType;
use App\Enums\ExerciseCategory;
use App\Enums\MuscleGroup;
use App\Models\Exercise;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StarterExerciseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $exercises = [
            ['Bench Press', EquipmentType::Barbell, MuscleGroup::Chest, ['Flat bench', 'BB press']],
            ['Incline Bench Press', EquipmentType::Barbell, MuscleGroup::Chest],
            ['Dumbbell Bench Press', EquipmentType::Dumbbell, MuscleGroup::Chest, ['DB press']],
            ['Incline Dumbbell Press', EquipmentType::Dumbbell, MuscleGroup::Chest],
            ['Chest Press', EquipmentType::Machine, MuscleGroup::Chest],
            ['Cable Fly', EquipmentType::Cable, MuscleGroup::Chest, ['Cable crossover']],
            ['Push-up', EquipmentType::Bodyweight, MuscleGroup::Chest, ['Push up', 'Pushup', 'Press up']],
            ['Dip', EquipmentType::Bodyweight, MuscleGroup::Triceps],
            ['Pull-up', EquipmentType::Bodyweight, MuscleGroup::Lats, ['Pull up', 'Pullup']],
            ['Chin-up', EquipmentType::Bodyweight, MuscleGroup::Lats, ['Chin up', 'Chinup']],
            ['Lat Pulldown', EquipmentType::Cable, MuscleGroup::Lats, ['Lat pull down']],
            ['Bent-over Row', EquipmentType::Barbell, MuscleGroup::Back, ['Barbell row']],
            ['Single-arm Row', EquipmentType::Dumbbell, MuscleGroup::Back, ['Dumbbell row']],
            ['Seated Row', EquipmentType::Cable, MuscleGroup::Back, ['Cable row']],
            ['Face Pull', EquipmentType::Cable, MuscleGroup::Shoulders],
            ['Overhead Press', EquipmentType::Barbell, MuscleGroup::Shoulders, ['OHP', 'Military press']],
            ['Shoulder Press', EquipmentType::Dumbbell, MuscleGroup::Shoulders],
            ['Lateral Raise', EquipmentType::Dumbbell, MuscleGroup::Shoulders, ['Side raise']],
            ['Reverse Fly', EquipmentType::Dumbbell, MuscleGroup::Shoulders, ['Rear delt fly']],
            ['Biceps Curl', EquipmentType::Dumbbell, MuscleGroup::Biceps, ['Bicep curl', 'DB curl']],
            ['Barbell Curl', EquipmentType::Barbell, MuscleGroup::Biceps],
            ['Hammer Curl', EquipmentType::Dumbbell, MuscleGroup::Biceps],
            ['Triceps Pushdown', EquipmentType::Cable, MuscleGroup::Triceps, ['Rope pushdown', 'Tricep push down']],
            ['Triceps Extension', EquipmentType::Dumbbell, MuscleGroup::Triceps, ['Tricep extension']],
            ['Back Squat', EquipmentType::Barbell, MuscleGroup::Quads, ['Barbell squat']],
            ['Front Squat', EquipmentType::Barbell, MuscleGroup::Quads],
            ['Bodyweight Squat', EquipmentType::Bodyweight, MuscleGroup::Quads, ['Air squat']],
            ['Goblet Squat', EquipmentType::Kettlebell, MuscleGroup::Quads],
            ['Bulgarian Split Squat', EquipmentType::Dumbbell, MuscleGroup::Quads],
            ['Walking Lunge', EquipmentType::Dumbbell, MuscleGroup::Quads],
            ['Reverse Lunge', EquipmentType::Bodyweight, MuscleGroup::Glutes],
            ['Leg Press', EquipmentType::Machine, MuscleGroup::Quads],
            ['Leg Extension', EquipmentType::Machine, MuscleGroup::Quads],
            ['Leg Curl', EquipmentType::Machine, MuscleGroup::Hamstrings, ['Hamstring curl']],
            ['Deadlift', EquipmentType::Barbell, MuscleGroup::Back, ['Conventional deadlift']],
            ['Romanian Deadlift', EquipmentType::Barbell, MuscleGroup::Hamstrings, ['RDL']],
            ['Trap Bar Deadlift', EquipmentType::TrapBar, MuscleGroup::Glutes, ['Hex bar deadlift']],
            ['Kettlebell Swing', EquipmentType::Kettlebell, MuscleGroup::Glutes, ['KB swing']],
            ['Hip Thrust', EquipmentType::Barbell, MuscleGroup::Glutes],
            ['Glute Bridge', EquipmentType::Bodyweight, MuscleGroup::Glutes],
            ['Calf Raise', EquipmentType::Machine, MuscleGroup::Calves],
            ['Crunch', EquipmentType::Bodyweight, MuscleGroup::Abs],
            ['Hanging Leg Raise', EquipmentType::Bodyweight, MuscleGroup::Abs],
            ['Sit-up', EquipmentType::Bodyweight, MuscleGroup::Abs, ['Sit up', 'Situp']],
        ];

        foreach ($exercises as $exercise) {
            [$name, $equipment, $muscle] = $exercise;

            Exercise::firstOrCreate(['name' => $name], [
                'category' => ExerciseCategory::Strength,
                'equipment' => $equipment,
                'primary_muscle' => $muscle,
                'aliases' => $exercise[3] ?? [],
            ]);
        }
    }
}
