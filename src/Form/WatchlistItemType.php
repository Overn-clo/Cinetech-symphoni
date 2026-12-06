<?php

namespace App\Form;

use App\Entity\Movie;
use App\Entity\WatchlistItem;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WatchlistItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('movie', EntityType::class, [
                'class' => Movie::class,
                'choice_label' => 'title',
                'label' => 'Film',
                'placeholder' => 'Choisir un film',
                'disabled' => $options['lock_movie'],
                'query_builder' => static fn (EntityRepository $repository) => $repository
                    ->createQueryBuilder('m')
                    ->orderBy('m.title', 'ASC'),
            ])
            ->add('progress', IntegerType::class, [
                'label' => 'Progression (%)',
                'attr' => ['min' => 0, 'max' => 100],
            ])
            ->add('note', TextareaType::class, [
                'label' => 'Note personnelle',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => WatchlistItem::class,
            'lock_movie' => false,
        ]);
        $resolver->setAllowedTypes('lock_movie', 'bool');
    }
}
