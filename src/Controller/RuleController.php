<?php

namespace App\Controller;

use App\Entity\Rule;
use App\Entity\Server;
use App\Service\ScheduleRunner;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/rule', name: 'api_rule_', priority: 10)]
class RuleController extends AbstractController
{

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(ManagerRegistry $registry): Response
    {
        $servers = $registry->getRepository(Rule::class)->findAll();

        return $this->json($servers, 200, [], [
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['rules','username','password','traces'],
            AbstractNormalizer::CALLBACKS => [
                'blockAt' => [$this,'convertTimeCallback'],
                'unblockAt' => [$this,'convertTimeCallback'],
            ],
        ]);
    }


    #[Route('', name: 'create  ', methods: ['POST'])]
    public function create(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        ManagerRegistry $registry,
        Request $request
    ): JsonResponse {
        return $this->storeRule($serializer, $request, $registry, $validator);
    }

    #[Route('/{rule}', name: 'show', methods: ['GET'])]
    public function show(#[MapEntity] Rule $rule): JsonResponse
    {
        return $this->json($rule, 200, [], [
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['rules', 'username', 'password', 'traces']
        ]);
    }

    #[Route('/{rule}', name: 'edit  ', methods: ['POST'])]
    public function edit(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        ManagerRegistry $registry,
        Request $request,
        #[MapEntity] Rule $rule
    ): JsonResponse {
        return $this->storeRule($serializer, $request, $registry, $validator, $rule);
    }

    #[Route('/{rule}', name: 'delete  ', methods: ['DELETE'])]
    public function delete(
        ManagerRegistry $registry,
        #[MapEntity] Rule $rule
    ): Response {
        $manager = $registry->getManager();
        $manager->remove($rule);
        $manager->flush();
        return new Response();
    }

    #[Route('/{rule}/status', name: 'status', methods: ['PUT'])]
    public function status(#[MapEntity] Rule $rule, Request $request, ManagerRegistry $registry): JsonResponse
    {
        $enabled = $request->toArray()['enabled'] ?? null;
        if (!is_bool($enabled)) {
            return $this->json(['error' => 'enabled boolean required'], 400);
        }

        $rule->setEnabled($enabled);
        $registry->getManager()->flush();

        return $this->json($rule, 200, [], [
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['rules', 'username', 'password', 'traces']
        ]);
    }

    #[Route('/{rule}/block', name: 'block', methods: ['POST'])]
    public function block(#[MapEntity] Rule $rule, ScheduleRunner $runner): JsonResponse
    {
        $runner->run(true, false, $rule);

        return $this->json($rule, 200, [], [
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['rules', 'username', 'password', 'traces']
        ]);
    }

    #[Route('/{rule}/unblock', name: 'unblock', methods: ['POST'])]
    public function unblock(#[MapEntity] Rule $rule, ScheduleRunner $runner): JsonResponse
    {
        $runner->run(false, true, $rule);

        return $this->json($rule, 200, [], [
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['rules', 'username', 'password', 'traces']
        ]);
    }


    /**
     * @param SerializerInterface $serializer
     * @param Request $request
     * @param ManagerRegistry $registry
     * @param ValidatorInterface $validator
     * @param Rule|null $rule
     * @return JsonResponse
     */
    public function storeRule(
        SerializerInterface $serializer,
        Request $request,
        ManagerRegistry $registry,
        ValidatorInterface $validator,
        ?Rule $rule = null
    ): JsonResponse {
        /** @var Rule $rule */
        $context = [
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['servers','traces']
        ];

        if ($rule) {
            $context[AbstractNormalizer::OBJECT_TO_POPULATE] = $rule;
        }

        $rule = $serializer->deserialize($request->getContent(), Rule::class, 'json', $context);
        $manager = $registry->getManager();
        $serverRepo = $manager->getRepository(Server::class);

        $rule->getServers()->clear();

        foreach ($request->toArray()['servers'] as $item) {
            $rule->addServer($serverRepo->find($item['id']));
        }

        $errors = $validator->validate($rule);

        if (count($errors) > 0) {
            return $this->json($errors, 400);
        }

        $manager = $registry->getManager();
        $manager->persist($rule);
        $manager->flush();

        return $this->json($rule, 200, [], [
            AbstractNormalizer::IGNORED_ATTRIBUTES => ['rules', 'username','password', 'traces']
        ] );
    }

    public function convertTimeCallback($innerObject, $outerObject, string $attributeName, ?string $format = null, array $context = []) : string {
        return $innerObject instanceof \DateTimeInterface ? $innerObject->format('H:i') : '';
    }
}
