<?php

namespace App\Controller;

use App\Entity\Offreemploi;
use App\Entity\Rate;
use App\Entity\User;
use App\Repository\ImageRepository;
use App\Repository\ImagesRepository;
use App\Repository\RateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class MainController extends AbstractController
{
    #[Route('/', name: 'app_main')]
    public function index(): Response
    {
        return $this->render('acceuil.html.twig');
    }
    #[Route('/mainrrh', name: 'app_main_rrh')]
    public function mainrrh(): Response
    {
        return $this->render('main/rrh.html.twig');
    }


    #[Route('/mainemp', name: 'app_main_emp', methods: ["GET"])]
    public function showFormation(EntityManagerInterface $entityManager, ImageRepository $imageRepository):Response
    {
        $liste=$imageRepository->findAll();
        return $this->render('main/Femp.html.twig',['list'=>$liste]);

    }

    #[Route('/{idcan}/maincan', name: 'app_main_can')]
    public function maincan(EntityManagerInterface $entityManager, RateRepository $rateRepository, $idcan): Response
    {
        // Récupérer TOUTES les offres d'emploi (avec ou sans images)
        $offres = $entityManager->createQueryBuilder()
            ->select('o', 'i')
            ->from(Offreemploi::class, 'o')
            ->leftJoin('o.images', 'i')
            ->getQuery()
            ->getResult();

        $lists = $rateRepository->topRatedOffer();
        $candidat = $entityManager->getRepository(User::class)->find($idcan);

        return $this->render('main/Can.html.twig', [
            'list' => $offres,
            'lists' => $lists
        ]);
    }

    #[Route('/db', name: 'app_db')]
    public function db(): Response
    {
        return $this->render('DBbase.html.twig');
    }
    #[Route('{idcan}/portfolioDetails/{idOffre}', name: 'app_details')]
    public function details($idOffre, EntityManagerInterface $entityManager, $idcan, RateRepository $rateRepository): Response
    {
        // Récupérer le candidat
        $candidat = $entityManager->getRepository(User::class)->find($idcan);

        // Récupérer l'offre complète
        $offre = $entityManager->getRepository(Offreemploi::class)->find($idOffre);

        if (!$offre) {
            throw $this->createNotFoundException('Offre non trouvée');
        }

        // Récupérer le rating de cet utilisateur pour cette offre
        $existingRating = null;
        if ($candidat) {
            $existingRating = $rateRepository->createQueryBuilder('r')
                ->join('r.user', 'u')
                ->join('r.offreemploi', 'o')
                ->where('u.iduser = :userId')
                ->andWhere('o.idOffre = :offerId')
                ->setParameter('userId', $idcan)
                ->setParameter('offerId', $idOffre)
                ->orderBy('r.id', 'DESC')
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
        }

        return $this->render('main/portfolio-details.html.twig', [
            'offre' => $offre, // Passer l'objet Offreemploi directement
            'candidat' => $candidat,
            'rating' => $existingRating
        ]);
    }


    #[Route('{idcan}/portfolioDetails/{idOffre}/like', name: 'app_like_offer', methods: ['GET', 'POST'])]
    public function likeOffer($idcan, EntityManagerInterface $entityManager, $idOffre, RateRepository $rateRepository): Response
    {
        $candidat = $entityManager->getRepository(User::class)->find($idcan);
        $offre = $entityManager->getRepository(Offreemploi::class)->find($idOffre);

        if (!$candidat || !$offre) {
            throw $this->createNotFoundException('Candidat ou offre non trouvé');
        }

        // Vérifier si l'utilisateur a déjà voté pour cette offre
        $existingRating = $rateRepository->createQueryBuilder('r')
            ->join('r.user', 'u')
            ->join('r.offreemploi', 'o')
            ->where('u.iduser = :userId')
            ->andWhere('o.idOffre = :offerId')
            ->setParameter('userId', $idcan)
            ->setParameter('offerId', $idOffre)
            ->getQuery()
            ->getOneOrNullResult();

        if ($existingRating) {
            // Mettre à jour le vote existant
            $existingRating->setRating("like");
        } else {
            // Créer un nouveau vote (UN SEUL)
            $rating = new Rate();
            $rating->setRating("like");
            $rating->setUser($candidat);
            $rating->setOffreemploi($offre);
            $entityManager->persist($rating);
        }

        $entityManager->flush();

        // Rediriger vers la page de détails
        return $this->redirectToRoute('app_details', [
            'idcan' => $idcan,
            'idOffre' => $idOffre
        ]);
    }

    #[Route('{idcan}/portfolioDetails/{idOffre}/dislike', name: 'app_dislike_offer', methods: ['GET', 'POST'])]
    public function dislikeOffer($idcan, EntityManagerInterface $entityManager, $idOffre, RateRepository $rateRepository): Response
    {
        $candidat = $entityManager->getRepository(User::class)->find($idcan);
        $offre = $entityManager->getRepository(Offreemploi::class)->find($idOffre);

        if (!$candidat || !$offre) {
            throw $this->createNotFoundException('Candidat ou offre non trouvé');
        }

        // Vérifier si l'utilisateur a déjà voté pour cette offre
        $existingRating = $rateRepository->createQueryBuilder('r')
            ->join('r.user', 'u')
            ->join('r.offreemploi', 'o')
            ->where('u.iduser = :userId')
            ->andWhere('o.idOffre = :offerId')
            ->setParameter('userId', $idcan)
            ->setParameter('offerId', $idOffre)
            ->getQuery()
            ->getOneOrNullResult();

        if ($existingRating) {
            // Mettre à jour le vote existant
            $existingRating->setRating("dislike");
        } else {
            // Créer un nouveau vote (UN SEUL)
            $rating = new Rate();
            $rating->setRating("dislike");
            $rating->setUser($candidat);
            $rating->setOffreemploi($offre);
            $entityManager->persist($rating);
        }

        $entityManager->flush();

        // Rediriger vers la page de détails
        return $this->redirectToRoute('app_details', [
            'idcan' => $idcan,
            'idOffre' => $idOffre
        ]);
    }
}
