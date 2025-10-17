<?php

namespace App\Form;

use App\Entity\Deployment;
use App\Entity\Project;
use App\Entity\Server;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DeploymentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('project', EntityType::class, [
                'class' => Project::class,
                'choice_label' => 'name',
                'label' => 'Projeto',
                'placeholder' => 'Selecione um projeto',
                'attr' => [
                    'class' => 'w-full bg-gray-700 border-gray-600 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all'
                ]
            ])
            ->add('server', EntityType::class, [
                'class' => Server::class,
                'choice_label' => 'name',
                'label' => 'Servidor de Destino',
                'placeholder' => 'Selecione um servidor',
                'attr' => [
                    'class' => 'w-full bg-gray-700 border-gray-600 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all'
                ]
            ])
            ->add('branch', TextType::class, [
                'label' => 'Branch ou ID do Card',
                'attr' => [
                    'class' => 'w-full bg-gray-700 border-gray-600 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all',
                    'placeholder' => 'Ex: main ou CDA-115'
                ],
                // O campo 'card' será preenchido programaticamente
                'mapped' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Deployment::class,
        ]);
    }
}
