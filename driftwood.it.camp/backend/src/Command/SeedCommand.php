<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:seed')]
class SeedCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CategoryRepository $categories,
        private readonly ProductRepository $products,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $map = [];
        foreach ([
            'small' => 'Маленькие',
            'medium' => 'Средние',
            'large' => 'Большие',
        ] as $slug => $name) {
            $category = $this->categories->findOneBy(['slug' => $slug]) ?? new Category($name, $slug);
            $this->em->persist($category);
            $map[$slug] = $category;
        }

        $rows = json_decode((string) file_get_contents($this->projectDir.'/data/products.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $row) {
            $product = $this->products->findOneBy(['slug' => $row['slug']]);
            if ($product) {
                $product->setLengthCm((string) $row['length']);
                continue;
            }
            $this->em->persist(new Product(
                $row['name'],
                $row['slug'],
                (int) $row['price'],
                $row['image'],
                $map[$row['category']],
                $row['legend'],
                (string) $row['length'],
            ));
        }

        $this->em->flush();
        $output->writeln('Добавлено товаров: '.count($rows));

        return Command::SUCCESS;
    }
}
