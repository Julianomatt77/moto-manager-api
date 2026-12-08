<?php

namespace App\Service;

use App\Entity\Depense;
use App\Entity\Entretien;
use App\Entity\Moto;
use Doctrine\ORM\EntityManagerInterface;

final class KilometrageService
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public function findLast(Moto $moto, \DateTimeInterface $date, ?object $exclude = null): float
    {
        $rows = [];
        foreach ([Depense::class, Entretien::class] as $class) {
            $qb = $this->em->createQueryBuilder()
                ->select('e.date', 'e.kilometrage')
                ->from($class, 'e')
                ->where('e.moto = :moto')
                ->andWhere('e.date <= :date')
                ->andWhere('e.kilometrage > 0')
                ->setParameter('moto', $moto)
                ->setParameter('date', $date)
                ->orderBy('e.date', 'DESC')
                ->addOrderBy('e.kilometrage', 'DESC')
                ->setMaxResults(1);

            if ($exclude instanceof $class) {
                $qb->andWhere('e.id != :id')->setParameter('id', $exclude->getId());
            }

            array_push($rows, ...$qb->getQuery()->getResult());
        }

        usort($rows, fn ($a, $b) => [$b['date'], $b['kilometrage']] <=> [$a['date'], $a['kilometrage']]);

        return (float) ($rows[0]['kilometrage'] ?? 0);
    }
}