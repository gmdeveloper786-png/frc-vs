<?php

declare(strict_types=1);

namespace App\Support;

final class AssessmentFormTemplateRegistry
{
    public static function options(): array
    {
        return collect(self::schemas())
            ->mapWithKeys(fn (array $schema, string $key): array => [$key => (string) $schema['title']])
            ->all();
    }

    public static function defaultServiceMappings(): array
    {
        return [
            'Speech Therapy'           => 'speech_therapy',
            'Remedial Therapy'         => 'remedial_therapy',
            'Occupational Therapy'     => 'occupational_therapy',
            'Physiotherapy'            => 'pediatric_physiotherapy',
            'Behavioral Therapy'       => 'behavioral_therapy',
            'School Readiness Program' => 'school_readiness',
        ];
    }

    public static function schemaFor(?string $key): ?array
    {
        if (! is_string($key) || $key === '') {
            return null;
        }

        return self::schemas()[$key] ?? null;
    }

    public static function schemas(): array
    {
        return [
            'speech_therapy'            => self::speechTherapySchema(),
            'behavioral_therapy'        => self::behavioralTherapySchema(),
            'occupational_therapy'      => self::occupationalTherapySchema(),
            'pediatric_physiotherapy'   => self::pediatricPhysiotherapySchema(),
            'school_readiness'          => self::learningReadinessSchema('School Readiness Program Assessment Form', true),
            'remedial_therapy'          => self::learningReadinessSchema('Remedial Therapy Assessment Form', true),
        ];
    }

    private static function speechTherapySchema(): array
    {
        return [
            'title' => 'Speech Therapy Assessment Form',
            'sections' => [
                [
                    'title' => 'Basic Information',
                    'fields' => [
                        self::text('child_name', 'Child Name'),
                        self::text('child_age', 'Age'),
                        self::text('child_gender', 'Gender'),
                    ],
                ],
                [
                    'title' => 'Clinical Details',
                    'fields' => [
                        self::text('diagnosis', 'Diagnosis'),
                        self::text('primary_concern', 'Primary Concern'),
                    ],
                ],
                [
                    'title' => 'Areas Assessed',
                    'fields' => [
                        self::radio('receptive_language', 'Receptive Language (Understanding)', [
                            'age_appropriate' => 'Age Appropriate',
                            'needs_support'   => 'Needs Support',
                        ]),
                        self::radio('expressive_language', 'Expressive Language (Speaking)', [
                            'age_appropriate' => 'Age Appropriate',
                            'needs_support'   => 'Needs Support',
                        ]),
                        self::radio('articulation_phonology', 'Articulation & Phonology', [
                            'clear'            => 'Clear',
                            'delayed_impaired' => 'Delayed/Impaired',
                        ]),
                        self::radio('fluency', 'Fluency', [
                            'fluent'    => 'Fluent',
                            'disfluent' => 'Disfluent',
                        ]),
                        self::radio('voice_quality', 'Voice Quality', [
                            'typical'  => 'Typical',
                            'atypical' => 'Atypical',
                        ]),
                        self::radio('oral_motor_skills', 'Oral Motor Skills', [
                            'functional'    => 'Functional',
                            'needs_support' => 'Needs Support',
                        ]),
                        self::radio('feeding_swallowing_skills', 'Feeding & Swallowing Skills', [
                            'functional' => 'Functional',
                            'impaired'   => 'Impaired',
                        ]),
                        self::radio('social_communication', 'Social Communication', [
                            'appropriate'    => 'Appropriate',
                            'needs_support'  => 'Needs Support',
                        ]),
                        self::radio('joint_attention', 'Joint Attention', [
                            'present' => 'Present',
                            'limited' => 'Limited',
                        ]),
                        self::radio('attention_participation', 'Attention & Participation', [
                            'adequate' => 'Adequate',
                            'reduced'  => 'Reduced',
                        ]),
                    ],
                ],
                [
                    'title' => 'Impression & Recommendations',
                    'fields' => [
                        self::textarea('clinical_impression', 'Clinical Impression'),
                        self::checkbox('recommendations', 'Recommendations', [
                            'speech_therapy_recommended'  => 'Speech Therapy Recommended',
                            'further_assessment_required' => 'Further Assessment Required',
                            'home_program_advised'        => 'Home Program Advised',
                            'parent_counseling'           => 'Parent Counseling Recommended',
                            'specialist_referral'         => 'Referral to Relevant Specialist',
                        ]),
                        self::textarea('additional_notes', 'Additional Notes'),
                    ],
                ],
            ],
        ];
    }

    private static function behavioralTherapySchema(): array
    {
        return [
            'title' => 'Behavior Therapy Assessment Form',
            'sections' => [
                [
                    'title' => 'Basic Information',
                    'fields' => [
                        self::text('child_name', 'Child Name'),
                        self::text('child_age', 'Age'),
                        self::text('child_gender', 'Gender'),
                    ],
                ],
                [
                    'title' => 'Presenting Concerns',
                    'fields' => [
                        self::checkbox('attention_activity', 'Attention & Activity', [
                            'hyperactivity' => 'Hyperactivity',
                            'inattention'   => 'Inattention',
                            'impulsivity'   => 'Impulsivity',
                        ]),
                        self::checkbox('behavioral_concerns', 'Behavioral Concerns', [
                            'tantrums'            => 'Tantrums',
                            'aggression'          => 'Aggression',
                            'non_compliance'      => 'Non-Compliance',
                            'emotional_outbursts' => 'Emotional Outbursts',
                        ]),
                        self::checkbox('social_emotional', 'Social & Emotional', [
                            'anxiety_fears'     => 'Anxiety / Fears',
                            'social_difficulties' => 'Social Difficulties',
                            'excessive_worrying'  => 'Excessive Worrying',
                            'easily_irritated'    => 'Easily Irritated',
                        ]),
                        self::checkbox('developmental_adaptive', 'Developmental & Adaptive', [
                            'repetitive_behaviours' => 'Repetitive Behaviours',
                            'sensory_sensitivities' => 'Sensory Sensitivities',
                            'delayed_learning'      => 'Delayed Learning Skills',
                            'self_care_difficulties' => 'Self-Care Difficulties',
                        ]),
                        self::checkbox('other_concerns', 'Other Concerns', [
                            'sleep_difficulties'       => 'Sleep Difficulties',
                            'school_performance'       => 'School Performance Concerns',
                            'excessive_screen_time'    => 'Excessive Screen Time',
                            'self_injurious_behaviour' => 'Self-Injurious Behaviour',
                            'other'                    => 'Other',
                        ]),
                        array_merge(self::text('other_concerns_detail', 'Other Details'), [
                            'group_with' => 'other_concerns',
                            'show_when'  => ['field' => 'other_concerns', 'contains' => 'other'],
                            'display_as' => 'chip',
                        ]),
                        self::checkbox('functional_impact', 'Functional Impact', [
                            'home'              => 'Home',
                            'school'            => 'School',
                            'social_functioning' => 'Social Functioning',
                        ]),
                        self::radio('severity', 'Severity', [
                            'none'     => 'None',
                            'mild'     => 'Mild',
                            'moderate' => 'Moderate',
                            'severe'   => 'Severe',
                        ]),
                    ],
                ],
                [
                    'title' => 'Additional Information',
                    'fields' => [
                        self::text('primary_concern', 'Primary Concern'),
                    ],
                ],
                [
                    'title' => 'Reinforcement & Preference Assessment',
                    'fields' => [
                        self::checkbox('preferred_reinforcers', 'Preferred Reinforcers', [
                            'edible'     => 'Edible',
                            'sensory'    => 'Sensory',
                            'activities' => 'Activities',
                        ]),
                        self::checkbox('recommended_reinforcement_system', 'Recommended Reinforcement System', [
                            'token_economy'          => 'Token Economy',
                            'fixed_reinforcement'    => 'Fixed Reinforcement',
                            'variable_reinforcement' => 'Variable Reinforcement',
                            'other'                  => 'Other',
                        ]),
                        array_merge(self::text('recommended_reinforcement_system_detail', 'Other Details'), [
                            'group_with' => 'recommended_reinforcement_system',
                            'show_when'  => ['field' => 'recommended_reinforcement_system', 'contains' => 'other'],
                            'display_as' => 'chip',
                        ]),
                        self::textarea('clinical_impression_tentative_diagnosis', 'Clinical Impression / Tentative Diagnosis'),
                    ],
                ],
            ],
        ];
    }

    private static function occupationalTherapySchema(): array
    {
        return [
            'title' => 'Occupational Therapy Assessment Form',
            'sections' => [
                [
                    'title' => 'Basic Information',
                    'fields' => [
                        self::text('child_name', 'Child Name'),
                        self::text('child_age', 'Age'),
                        self::text('child_gender', 'Gender'),
                        self::text('therapist_name', 'Therapist Name'),
                        self::text('referral_consultant', 'Referral / Consultant'),
                    ],
                ],
                [
                    'title' => 'Primary Concerns',
                    'fields' => [
                        self::checkbox('primary_concerns', 'Primary Concerns', [
                            'fine_motor_skills'  => 'Fine Motor Skills',
                            'gross_motor_skills' => 'Gross Motor Skills',
                            'sensory_issues'     => 'Sensory Issues',
                            'adl_difficulties'   => 'ADL Difficulties',
                            'attention_focus'    => 'Attention / Focus',
                            'behavioural_concerns' => 'Behavioural Concerns',
                            'other'              => 'Other',
                        ]),
                        array_merge(self::text('primary_concern_other', 'Other Details'), [
                            'group_with' => 'primary_concerns',
                            'show_when'  => ['field' => 'primary_concerns', 'contains' => 'other'],
                            'display_as' => 'chip',
                        ]),
                    ],
                ],
                [
                    'title' => 'Medical & Developmental History',
                    'fields' => [
                        self::text('diagnosis', 'Diagnosis'),
                        self::radio('medication', 'Medication', self::yesNo()),
                        self::radio('seizures', 'Seizures', self::yesNo()),
                        self::checkbox('birth_history', 'Birth History', [
                            'prenatal'    => 'Prenatal',
                            'perinatal'   => 'Perinatal',
                            'postnatal'   => 'Postnatal',
                            'no_concerns' => 'No Concerns',
                        ]),
                        self::checkbox('developmental_delay', 'Developmental Delay', [
                            'head_control'      => 'Head Control',
                            'sitting'           => 'Sitting',
                            'crawling'          => 'Crawling',
                            'walking'           => 'Walking',
                            'speech_language'   => 'Speech & Language',
                        ]),
                    ],
                ],
                [
                    'title' => 'Motor Skills Assessment',
                    'fields' => [
                        self::radio('muscle_tone', 'Muscle Tone', [
                            'normal'   => 'Normal',
                            'hypertonic' => 'Hypertonic',
                            'hypotonic'  => 'Hypotonic',
                        ]),
                        self::radio('hand_dominance', 'Hand Dominance', [
                            'right'           => 'Right',
                            'left'            => 'Left',
                            'not_established' => 'Not Established',
                        ]),
                        self::checkbox('fine_motor_skills', 'Fine Motor Skills', [
                            'weak_grasp'            => 'Weak Grasp',
                            'poor_hand_eye'         => 'Poor Hand-Eye Coordination',
                            'manipulation_difficulty' => 'Manipulation Difficulty',
                            'pencil_control_issues' => 'Pencil Control Issues',
                        ]),
                        self::checkbox('gross_motor_skills', 'Gross Motor Skills', [
                            'poor_balance'            => 'Poor Balance',
                            'coordination_difficulty' => 'Coordination Difficulty',
                            'toe_walking'             => 'Toe Walking',
                            'low_endurance'           => 'Low Endurance',
                            'postural_instability'    => 'Postural Instability',
                        ]),
                    ],
                ],
                [
                    'title' => 'Functional & Sensory Profile',
                    'fields' => [
                        self::checkbox('activities_of_daily_living', 'Activities of Daily Living (ADLs)', [
                            'feeding'          => 'Feeding',
                            'dressing'         => 'Dressing',
                            'grooming'         => 'Grooming',
                            'toileting'        => 'Toileting',
                            'sleeping_issues'  => 'Sleeping Issues',
                        ]),
                        self::checkbox('sensory_processing', 'Sensory Processing', [
                            'tactile'        => 'Tactile',
                            'vestibular'     => 'Vestibular',
                            'auditory'       => 'Auditory',
                            'proprioceptive' => 'Proprioceptive',
                            'visual_sensitivity' => 'Visual Sensitivity',
                        ]),
                        self::checkbox('recommendations', 'Recommendations', [
                            'occupational_therapy' => 'Occupational Therapy',
                            'home_program'         => 'Home Program',
                            'sensory_diet'         => 'Sensory Diet',
                            'parent_training'      => 'Parent Training',
                            'further_assessment'   => 'Further Assessment',
                            'school_support'       => 'School Support',
                            'other'                => 'Other',
                        ]),
                        array_merge(self::textarea('other_recommendations', 'Other Recommendations'), [
                            'group_with' => 'recommendations',
                            'show_when'  => ['field' => 'recommendations', 'contains' => 'other'],
                            'display_as' => 'chip',
                        ]),
                    ],
                ],
            ],
        ];
    }

    private static function pediatricPhysiotherapySchema(): array
    {
        return [
            'title' => 'Pediatric Physiotherapy Assessment Form',
            'sections' => [
                [
                    'title' => 'Basic Information',
                    'fields' => [
                        self::text('child_name', 'Child Name'),
                        self::text('child_age', 'Age'),
                        self::text('child_gender', 'Gender'),
                    ],
                ],
                [
                    'title' => 'Referral Details',
                    'fields' => [
                        self::text('referring_doctor', 'Referring Doctor'),
                        self::text('medical_diagnosis', 'Medical Diagnosis'),
                        self::textarea('reason_for_referral', 'Reason for Referral'),
                    ],
                ],
                [
                    'title' => 'Medical History',
                    'fields' => [
                        self::radio('maternal_illness', 'Maternal Illness', self::yesNo()),
                        self::radio('hypertension_diabetes', 'Hypertension / Diabetes', self::yesNo()),
                        self::radio('infection_in_pregnancy', 'Infection in Pregnancy', self::yesNo()),
                        self::radio('medication_use', 'Medication Use', self::yesNo()),
                        self::text('gestational_age', 'Gestational Age'),
                        self::radio('delivery_type', 'Delivery Type', [
                            'normal_vaginal' => 'Normal Vaginal',
                            'c_section'      => 'C-Section',
                            'assisted'       => 'Assisted',
                        ]),
                        self::radio('birth_weight', 'Birth Weight Concern', self::yesNo()),
                        self::radio('delayed_cry_asphyxia', 'Delayed Cry / Asphyxia', self::yesNo()),
                        self::radio('neonatal_jaundice', 'Neonatal Jaundice', self::yesNo()),
                        self::radio('seizures', 'Seizures', self::yesNo()),
                        self::radio('hospital_admissions', 'Hospital Admissions', self::yesNo()),
                        self::radio('surgeries', 'Surgeries', self::yesNo()),
                        self::text('nicu_stay_duration', 'NICU Stay Duration'),
                        self::textarea('complications', 'Complications'),
                        self::textarea('significant_illnesses', 'Significant Illnesses'),
                    ],
                ],
                [
                    'title' => 'Developmental Milestones',
                    'fields' => [
                        self::text('milestone_head_control', 'Head Control - Age Achieved'),
                        self::text('milestone_rolling', 'Rolling - Age Achieved'),
                        self::text('milestone_sitting', 'Sitting - Age Achieved'),
                        self::text('milestone_crawling', 'Crawling - Age Achieved'),
                        self::text('milestone_standing', 'Standing - Age Achieved'),
                        self::text('milestone_walking', 'Walking - Age Achieved'),
                        self::text('milestone_speech_first_words', 'Speech (First Words) - Age Achieved'),
                    ],
                ],
                [
                    'title' => 'Physical Assessment',
                    'fields' => [
                        self::radio('posture', 'Posture', [
                            'normal'   => 'Normal',
                            'abnormal' => 'Abnormal',
                        ]),
                        self::radio('muscle_tone', 'Muscle Tone', [
                            'normal' => 'Normal',
                            'hypo'   => 'Hypo',
                            'hyper'  => 'Hyper',
                            'mixed'  => 'Mixed',
                        ]),
                        self::radio('rom', 'ROM', [
                            'normal'     => 'Normal',
                            'restricted' => 'Restricted',
                        ]),
                        self::radio('strength', 'Strength', [
                            'normal'  => 'Normal',
                            'reduced' => 'Reduced',
                        ]),
                        self::radio('balance', 'Balance', [
                            'good' => 'Good',
                            'fair' => 'Fair',
                            'poor' => 'Poor',
                        ]),
                        self::radio('coordination', 'Coordination', [
                            'normal'   => 'Normal',
                            'impaired' => 'Impaired',
                        ]),
                        self::radio('reflexes', 'Reflexes', [
                            'normal'   => 'Normal',
                            'abnormal' => 'Abnormal',
                        ]),
                    ],
                ],
                [
                    'title' => 'Functional Assessment',
                    'fields' => [
                        self::radio('bed_mobility', 'Bed Mobility', [
                            'independent' => 'Independent',
                            'assisted'    => 'Assisted',
                        ]),
                        self::radio('sitting', 'Sitting', [
                            'independent' => 'Independent',
                            'assisted'    => 'Assisted',
                        ]),
                        self::radio('standing', 'Standing', [
                            'independent' => 'Independent',
                            'assisted'    => 'Assisted',
                        ]),
                        self::radio('walking', 'Walking', [
                            'independent' => 'Independent',
                            'assisted'    => 'Assisted',
                            'walker'      => 'Walker',
                            'kafo_afo'    => 'KAFO/AFO',
                        ]),
                        self::radio('stairs', 'Stairs', [
                            'independent' => 'Independent',
                            'assisted'    => 'Assisted',
                        ]),
                        self::radio('pain_score_present', 'Pain Score Present', self::yesNo()),
                        self::text('pain_score', 'Pain Score (0-10)'),
                    ],
                ],
                [
                    'title' => 'Gross Motor Skills Checklist',
                    'fields' => [
                        self::checkbox('gross_motor_skills', 'Gross Motor Skills', [
                            'head_control' => 'Head Control',
                            'rolling'      => 'Rolling',
                            'sitting'      => 'Sitting',
                            'crawling'     => 'Crawling',
                            'kneeling'     => 'Kneeling',
                            'standing'     => 'Standing',
                            'walking'      => 'Walking',
                            'running'      => 'Running',
                            'jumping'      => 'Jumping',
                        ]),
                        self::checkbox('treatment_plan', 'Treatment Plan', [
                            'ndt'                  => 'NDT',
                            'stretching'           => 'Stretching',
                            'strengthening'        => 'Strengthening',
                            'balance_training'     => 'Balance Training',
                            'gait_training'        => 'Gait Training',
                            'functional_training'  => 'Functional Training',
                            'parent_education'     => 'Parent Education',
                            'home_exercise_program' => 'Home Exercise Program',
                        ]),
                        self::textarea('therapist_notes_clinical_impression', 'Therapist Notes / Clinical Impression'),
                    ],
                ],
            ],
        ];
    }

    private static function learningReadinessSchema(string $title, bool $includeBasicInformation = false, bool $includeTherapistName = false): array
    {
        $sections = [];

        if ($includeBasicInformation) {
            $basicFields = [
                self::text('child_name', 'Child Name'),
                self::text('child_age', 'Age'),
                self::text('child_gender', 'Gender'),
            ];

            if ($includeTherapistName) {
                $basicFields[] = self::text('therapist_name', 'Therapist Name');
            }

            $basicFields[] = self::text('present_complaints', 'Present Complaints');

            $sections[] = [
                'title' => 'Basic Information',
                'fields' => $basicFields,
            ];
        }

        $sections = array_merge($sections, [
            [
                'title' => 'Developmental Milestones',
                'fields' => [
                    self::checkbox('developmental_milestones', 'Developmental Milestones', [
                        'sitting'             => 'Sitting',
                        'crawling'            => 'Crawling',
                        'walking'             => 'Walking',
                        'speech_development'  => 'Speech Development',
                    ]),
                ],
            ],
            [
                'title' => 'Self-Care Skills',
                'fields' => [
                    self::checkbox('self_care_skills', 'Self-Care Skills', [
                        'feeding'         => 'Feeding',
                        'dressing'        => 'Dressing',
                        'toilet_training' => 'Toilet Training',
                        'independent'     => 'Independent',
                    ]),
                ],
            ],
            [
                'title' => 'Behavioral Concerns',
                'fields' => [
                    self::checkbox('behavioral_concerns', 'Behavioral Concerns', [
                        'hyperactivity'  => 'Hyperactivity',
                        'aggression'     => 'Aggression',
                        'anxiety'        => 'Anxiety',
                        'tantrums'       => 'Tantrums',
                        'sensory_issues' => 'Sensory Issues',
                    ]),
                ],
            ],
            [
                'title' => 'Social Skills',
                'fields' => [
                    self::checkbox('social_skills', 'Social Skills', [
                        'good_eye_contact'          => 'Good Eye Contact',
                        'limited_eye_contact'       => 'Limited Eye Contact',
                        'plays_with_peers'          => 'Plays with Peers',
                        'difficulty_social_interaction' => 'Difficulty in Social Interaction',
                    ]),
                ],
            ],
            [
                'title' => 'Communication',
                'fields' => [
                    self::checkbox('communication', 'Communication', [
                        'verbal'     => 'Verbal',
                        'non_verbal' => 'Non-Verbal',
                        'gestures'   => 'Gestures',
                        'pecs_aac'   => 'PECS/AAC',
                    ]),
                ],
            ],
            [
                'title' => 'Follows Instructions',
                'fields' => [
                    self::checkbox('follows_instructions', 'Follows Instructions', [
                        'one_step'           => 'One-Step',
                        'two_step'           => 'Two-Step',
                        'requires_prompting' => 'Requires Prompting',
                    ]),
                ],
            ],
            [
                'title' => 'Pre-Academic Skills',
                'fields' => [
                    self::checkbox('pre_academic_skills', 'Pre-Academic Skills', [
                        'pencil_holding' => 'Pencil Holding',
                        'scribbling'     => 'Scribbling',
                        'tracing'        => 'Tracing',
                        'matching'       => 'Matching',
                        'drawing'        => 'Drawing',
                    ]),
                ],
            ],
            [
                'title' => 'Academic Skills',
                'fields' => [
                    self::checkbox('academic_skills', 'Academic Skills', [
                        'reading'              => 'Reading',
                        'writing'              => 'Writing',
                        'mathematics'          => 'Mathematics',
                        'number_recognition'   => 'Number Recognition',
                        'alphabet_recognition' => 'Alphabet Recognition',
                        'urdu_letter_recognition' => 'Urdu Letter Recognition',
                    ]),
                    self::textarea('recommendations_intervention_plan', 'Recommendations / Intervention Plan'),
                ],
            ],
        ]);

        return [
            'title' => $title,
            'sections' => $sections,
        ];
    }

    private static function text(string $name, string $label, int $max = 5000): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'text', 'max' => $max];
    }

    private static function textarea(string $name, string $label, int $max = 5000): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'textarea', 'max' => $max];
    }

    private static function checkbox(string $name, string $label, array $options): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'checkbox_group', 'options' => $options];
    }

    private static function radio(string $name, string $label, array $options): array
    {
        return ['name' => $name, 'label' => $label, 'type' => 'radio', 'options' => $options];
    }

    private static function yesNo(): array
    {
        return ['yes' => 'Yes', 'no' => 'No'];
    }
}
