<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Collection;
use App\Entity\Monster;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class MonsterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $stat = fn(string $label) => [
            'required' => false,
            'label' => $label,
            'empty_data' => '0',
            'attr' => ['min' => 0],
        ];

        $rate = fn(string $label) => [
            'required' => false,
            'label' => $label,
            'empty_data' => '0',
            'attr' => ['min' => 0, 'max' => 100],
        ];

        $builder
            ->add('name', TextType::class, [
                'constraints' => [new NotBlank(message: 'Name is required')],
                'attr' => ['required' => true, 'maxlength' => 255],
            ])
            ->add('level', IntegerType::class, $stat('Level'))
            ->add('className', TextType::class, [
                'required' => false,
                'label' => 'Class',
                'empty_data' => '',
                'attr' => ['maxlength' => 100],
            ])
            ->add('xp', IntegerType::class, $stat('XP'))
            ->add('hp', IntegerType::class, $stat('HP'))
            ->add('maxHp', IntegerType::class, $stat('Max HP'))
            ->add('mp', IntegerType::class, $stat('MP'))
            ->add('maxMp', IntegerType::class, $stat('Max MP'))
            ->add('tp', IntegerType::class, $stat('TP'))
            ->add('maxTp', IntegerType::class, $stat('Max TP'))
            ->add('atk', IntegerType::class, $stat('ATK'))
            ->add('def', IntegerType::class, $stat('DEF'))
            ->add('mat', IntegerType::class, $stat('MAT'))
            ->add('mdf', IntegerType::class, $stat('MDF'))
            ->add('agi', IntegerType::class, $stat('AGI'))
            ->add('luk', IntegerType::class, $stat('LUK'))
            ->add('hit', IntegerType::class, $rate('HIT'))
            ->add('eva', IntegerType::class, $rate('EVA'))
            ->add('cri', IntegerType::class, $rate('CRI'))
            ->add('gold', IntegerType::class, $stat('Gold'))
            ->add('location', TextType::class, [
                'required' => false,
                'empty_data' => '',
                'attr' => ['maxlength' => 500],
            ])
            ->add('spriteSheetFile', FileType::class, [
                'label' => 'Sprite Sheet PNG',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(maxSize: '4M', mimeTypes: ['image/png', 'image/gif', 'image/webp']),
                ],
                'attr' => ['accept' => 'image/png,image/gif,image/webp'],
            ])
            ->add('spriteFrameWidth', IntegerType::class, [
                'label' => 'Frame Width (px)',
                'mapped' => false,
                'required' => false,
                'data' => $options['sprite_meta']['frameWidth'] ?? null,
                'attr' => ['min' => 1],
            ])
            ->add('spriteFrameHeight', IntegerType::class, [
                'label' => 'Frame Height (px)',
                'mapped' => false,
                'required' => false,
                'data' => $options['sprite_meta']['frameHeight'] ?? null,
                'attr' => ['min' => 1],
            ])
            ->add('spriteColumns', IntegerType::class, [
                'label' => 'Columns',
                'mapped' => false,
                'required' => false,
                'data' => $options['sprite_meta']['columns'] ?? null,
                'attr' => ['min' => 1],
            ])
            ->add('spriteRows', IntegerType::class, [
                'label' => 'Rows',
                'mapped' => false,
                'required' => false,
                'data' => $options['sprite_meta']['rows'] ?? null,
                'attr' => ['min' => 1],
            ])
            ->add('spriteAnimationSpeed', IntegerType::class, [
                'label' => 'Animation Speed (ms)',
                'mapped' => false,
                'required' => false,
                'data' => $options['sprite_meta']['animationSpeed'] ?? 200,
                'attr' => ['min' => 50, 'max' => 2000],
            ])
            // Static sprite uploads (unmapped)
            ->add('spriteBattleFile', FileType::class, [
                'label' => 'Battle Sprite',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(maxSize: '2M', mimeTypes: ['image/png', 'image/gif', 'image/jpeg', 'image/webp']),
                ],
                'attr' => ['accept' => 'image/png,image/gif,image/jpeg,image/webp'],
            ])
            ->add('spriteDungeonFile', FileType::class, [
                'label' => 'Dungeon Sprite',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(maxSize: '2M', mimeTypes: ['image/png', 'image/gif', 'image/jpeg', 'image/webp']),
                ],
                'attr' => ['accept' => 'image/png,image/gif,image/jpeg,image/webp'],
            ])
            ->add('spriteBattleCreditName', TextType::class, [
                'label' => 'Battle sprite — credit name',
                'mapped' => false,
                'required' => false,
                'data' => $options['credits']['battle']['name'] ?? '',
                'attr' => ['placeholder' => 'Artist name or URL'],
            ])
            ->add('spriteBattleCreditLicense', ChoiceType::class, [
                'label' => 'Battle sprite — license',
                'mapped' => false,
                'required' => false,
                'placeholder' => '— no license —',
                'data' => $options['credits']['battle']['license'] ?? null,
                'choices' => ['CC0 (public domain)' => 'cc0', 'CC-BY 4.0' => 'cc-by-4.0'],
            ])
            ->add('spriteDungeonCreditName', TextType::class, [
                'label' => 'Dungeon sprite — credit name',
                'mapped' => false,
                'required' => false,
                'data' => $options['credits']['dungeon']['name'] ?? '',
                'attr' => ['placeholder' => 'Artist name or URL'],
            ])
            ->add('spriteDungeonCreditLicense', ChoiceType::class, [
                'label' => 'Dungeon sprite — license',
                'mapped' => false,
                'required' => false,
                'placeholder' => '— no license —',
                'data' => $options['credits']['dungeon']['license'] ?? null,
                'choices' => ['CC0 (public domain)' => 'cc0', 'CC-BY 4.0' => 'cc-by-4.0'],
            ])
            ->add('collection', EntityType::class, [
                'class' => Collection::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => '— No collection (user-created) —',
                'label' => 'Collection',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Monster::class,
            'sprite_meta' => [],
            'credits' => [],
        ]);
    }
}
