<?php

namespace App\Entity;

use App\Repository\ProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'O nome do projeto é obrigatório.')]
    #[Assert\Length(min: 3, minMessage: 'O nome deve ter no mínimo {{ limit }} caracteres.')]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'O provedor é obrigatório.')]
    private ?string $provider = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'A URL do repositório é obrigatória.')]
    #[Assert\Url(message: 'A URL "{{ value }}" não é uma URL válida.')]
    private ?string $repositoryUrl = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'A branch padrão é obrigatória.')]
    private ?string $defaultBranch = null;

    #[ORM\Column(length: 1024, nullable: true)]
    private ?string $apiToken = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * @var Collection<int, Deployment>
     */
    #[ORM\OneToMany(targetEntity: Deployment::class, mappedBy: 'project', orphanRemoval: true)]
    private Collection $deployments;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'O diretório de deploy é obrigatório.')]
    private ?string $deployDirectory = null;

    public function __construct()
    {
        $this->deployments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getProvider(): ?string
    {
        return $this->provider;
    }

    public function setProvider(string $provider): static
    {
        $this->provider = $provider;

        return $this;
    }

    public function getRepositoryUrl(): ?string
    {
        return $this->repositoryUrl;
    }

    public function setRepositoryUrl(string $repositoryUrl): static
    {
        $this->repositoryUrl = $repositoryUrl;

        return $this;
    }

    public function getDefaultBranch(): ?string
    {
        return $this->defaultBranch;
    }

    public function setDefaultBranch(string $defaultBranch): static
    {
        $this->defaultBranch = $defaultBranch;

        return $this;
    }

    public function getApiToken(): ?string
    {
        return $this->apiToken;
    }

    public function setApiToken(?string $apiToken): static
    {
        $this->apiToken = $apiToken;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * @return Collection<int, Deployment>
     */
    public function getDeployments(): Collection
    {
        return $this->deployments;
    }

    public function addDeployment(Deployment $deployment): static
    {
        if (!$this->deployments->contains($deployment)) {
            $this->deployments->add($deployment);
            $deployment->setProject($this);
        }

        return $this;
    }

    public function removeDeployment(Deployment $deployment): static
    {
        if ($this->deployments->removeElement($deployment)) {
            // set the owning side to null (unless already changed)
            if ($deployment->getProject() === $this) {
                $deployment->setProject(null);
            }
        }

        return $this;
    }

    public function getDeployDirectory(): ?string
    {
        return $this->deployDirectory;
    }

    public function setDeployDirectory(string $deployDirectory): static
    {
        $this->deployDirectory = $deployDirectory;

        return $this;
    }
}

