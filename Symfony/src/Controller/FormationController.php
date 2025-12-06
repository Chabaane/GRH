<?php

namespace App\Controller;

use App\Entity\Formation;
use App\Entity\Image;
use App\Form\FormationType;
use App\Services\QrcodeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/formation')]
class FormationController extends AbstractController
{
    #[Route('/', name: 'app_formation_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $formations = $entityManager
            ->getRepository(Formation::class)
            ->findAll();

        return $this->render('formation/index.html.twig', [
            'formations' => $formations,
        ]);
    }

    #[Route('/new', name: 'app_formation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, QrcodeService $qrcodeService): Response
    {
        $qrCode = null;
        $formation = new Formation();
        $form = $this->createForm(FormationType::class, $formation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // QR code
                $qrCode = $qrcodeService->qrcode("c'est une formation de ". $formation->getNomFor()." de nombre de participants maximum".$formation->getNumbrMaxPer());
            } catch (\Exception $e) {
                $this->addFlash('warning', 'QR code non généré: ' . $e->getMessage());
            }

            // Gestion des images
            $images = $form->get('images')->getData();

            if ($images) {
                foreach($images as $image) {
                    try {
                        // Générer un nom unique
                        $fichier = md5(uniqid()) . '.' . $image->guessExtension();

                        // Déplacer le fichier
                        $image->move(
                            $this->getParameter('image_directory'),
                            $fichier
                        );

                        // Créer et associer l'image
                        $img = new Image();
                        $img->setName($fichier);
                        $formation->addImage($img);

                    } catch (\Exception $e) {
                        $this->addFlash('error', 'Erreur lors de l\'upload d\'une image: ' . $e->getMessage());
                    }
                }
            }

            $entityManager->persist($formation);
            $entityManager->flush();

            $this->addFlash('success', 'Formation créée avec succès!');
            return $this->redirectToRoute('app_formation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('formation/new.html.twig', [
            'formation' => $formation,
            'form' => $form,
            'qrCode' => $qrCode
        ]);
    }


    #[Route('/{idFor}', name: 'app_formation_show', methods: ['GET'])]
    public function show(Formation $formation): Response
    {
        return $this->render('formation/show.html.twig', [
            'formation' => $formation,
        ]);
    }

    #[Route('/{idFor}/edit', name: 'app_formation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Formation $formation, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(FormationType::class, $formation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_formation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('formation/edit.html.twig', [
            'formation' => $formation,
            'form' => $form,
        ]);
    }

    #[Route('/{idFor}', name: 'app_formation_delete', methods: ['POST'])]
    public function delete(Request $request, Formation $formation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$formation->getIdFor(), $request->request->get('_token'))) {
            $entityManager->remove($formation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_formation_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * @route("/recherche",name="recherche" ,methods={"GET","POST"})
     *
     *
     */
    public function recherche(Request $req, EntityManagerInterface $entityManager)
    {
        $data = $req->get('searche');
        $repository = $entityManager->getRepository(Formation::class);
        $produits = $repository->findBy(['nomFor' => $data]);
        return $this->render('formation/index.html.twig', [
            'formations' => $produits
        ]);
    }
}
