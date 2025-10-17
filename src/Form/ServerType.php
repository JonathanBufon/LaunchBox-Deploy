<?php

namespace App\Form;

use App\Entity\Server;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ServerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome do Servidor',
                'attr' => [
                    'class' => 'w-full bg-gray-700 border-gray-600 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all',
                    'placeholder' => 'Ex: Servidor de Produção'
                ]
            ])
            ->add('host', TextType::class, [
                'label' => 'Host (IP ou Domínio)',
                'attr' => [
                    'class' => 'w-full bg-gray-700 border-gray-600 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all',
                    'placeholder' => 'Ex: 192.168.1.100'
                ]
            ])
            ->add('user', TextType::class, [
                'label' => 'Usuário SSH',
                'attr' => [
                    'class' => 'w-full bg-gray-700 border-gray-600 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all',
                    'placeholder' => 'Ex: root'
                ]
            ])
            ->add('password', PasswordType::class, [
                'label' => 'Senha SSH',
                'required' => false,
                'mapped' => false, // Importante: Gerenciamos a senha manualmente no controller
                'attr' => [
                    'class' => 'w-full bg-gray-700 border-gray-600 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all',
                    'placeholder' => 'Deixe em branco para não alterar'
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Server::class,
        ]);
    }
}
