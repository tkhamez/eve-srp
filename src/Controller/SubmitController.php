<?php

declare(strict_types=1);

namespace EveSrp\Controller;

use Doctrine\ORM\EntityManagerInterface;
use EveSrp\Controller\Traits\RequestParameter;
use EveSrp\Controller\Traits\TwigResponse;
use EveSrp\FlashMessage;
use EveSrp\Model\Character;
use EveSrp\Model\Permission;
use EveSrp\Model\Request;
use EveSrp\Repository\CharacterRepository;
use EveSrp\Repository\DivisionRepository;
use EveSrp\Repository\RequestRepository;
use EveSrp\Service\ApiService;
use EveSrp\Service\UserService;
use EveSrp\Settings;
use EveSrp\Type;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

class SubmitController
{
    use RequestParameter;
    use TwigResponse;

    private string $esiBaseUrl;

    private string $killboardBaseUrl;

    private ?int $inputDivision = null;

    private ?string $inputUrl = null;

    private ?string $inputDetails = null;

    public function __construct(
        private readonly UserService            $userService,
        private readonly ApiService             $apiService,
        private readonly EntityManagerInterface $entityManager,
        private readonly DivisionRepository     $divisionRepository,
        private readonly CharacterRepository    $characterRepository,
        private readonly RequestRepository      $requestRepository,
        private readonly FlashMessage           $flashMessage,
        Settings                                $settings,
        Environment                             $environment,
    ) {
        $this->esiBaseUrl = $settings['URLs']['esi'];
        $this->killboardBaseUrl = $settings['URLs']['zkillboard'];

        $this->twigResponse($environment);
    }

    /**
     * @noinspection PhpUnusedParameterInspection
     */
    public function showForm(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->render($response, 'pages/submit.twig', [
            'divisions' => $this->userService->getDivisionsWithRoles([Permission::SUBMIT]),
            'selectedDivision' => $this->inputDivision,
            'url' => $this->inputUrl,
            'details' => $this->inputDetails,
            'killboardUrl' => $this->killboardBaseUrl,
        ]);
    }

    public function submitForm(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $this->inputDivision = (int) $this->paramPost($request, 'division');
        $this->inputUrl = (string) $this->paramPost($request, 'url');
        $this->inputDetails = (string) $this->paramPost($request, 'details');

        if (($srpRequest = $this->createSrpRequest()) !== null) {
            return $response->withHeader('Location', "/request/{$srpRequest->getId()}")->withStatus(302);
        } else {
            return $this->showForm($request, $response);
        }
    }

    private function createSrpRequest(): ?Request
    {
        if ($this->inputDivision <= 0 || empty($this->inputUrl) || empty(trim($this->inputDetails))) {
            $this->flashMessage->addMessage('Please fill in all fields.', FlashMessage::TYPE_WARNING);
            return null;
        }

        $user = $this->userService->getAuthenticatedUser();
        if (!$user) {
            $this->flashMessage->addMessage('Logged in user not found.', FlashMessage::TYPE_WARNING);
            return null;
        }

        $division = $this->divisionRepository->find($this->inputDivision);
        if (!$this->userService->hasDivisionRole($division, Permission::SUBMIT)) {
            $this->flashMessage->addMessage('Invalid division.', FlashMessage::TYPE_WARNING);
            return null;
        }

        // Get ESI URL
        if (str_starts_with($this->inputUrl, $this->esiBaseUrl)) {
            $esiPath = $this->apiService->getKillMailEsiPathWithoutVersion($this->inputUrl);
        } elseif (!empty($this->killboardBaseUrl) && str_starts_with($this->inputUrl, $this->killboardBaseUrl)) {
            $esiPath = $this->apiService->getEsiPathFromZKillboardUrl($this->inputUrl);
            if (!$esiPath) {
                $this->flashMessage->addMessage(
                    'Could not get ESI URL from zKillboard URL. '
                    . 'Consider submitting the in-game external kill link.',
                    FlashMessage::TYPE_WARNING
                );
                return null;
            }
        } else {
            $this->flashMessage->addMessage('Invalid link.', FlashMessage::TYPE_WARNING);
            return null;
        }

        $id = $this->apiService->getKillIdFromEsiPath($esiPath);
        if ($id === 0) {
            $this->flashMessage->addMessage('Invalid link.', FlashMessage::TYPE_WARNING);
            return null;
        }

        // Check if request exists already.
        if ($this->requestRepository->find($id)) {
            $this->flashMessage->addMessage('This request already exists.', FlashMessage::TYPE_WARNING);
            return null;
        }

        // Create request
        $request = new Request();
        $request
            ->setId($id)
            ->setCreated(new \DateTime())
            ->setStatus(Type::OPEN)
            ->setUser($user)
            ->setDivision($division)
            ->setDetails($this->inputDetails)
            ->setEsiHash($this->apiService->getHashFromEsiPath($esiPath));
        if (!$this->setDataFromEsi($request, $esiPath)) {
            return null;
        }

        // persist and return
        $this->entityManager->persist($request);
        $this->entityManager->flush();
        return $request;
    }

    private function setDataFromEsi(Request $request, string $esiPath): bool
    {
        $killMailData = $this->apiService->getJsonData($esiPath);
        if ($killMailData === null) {
            $this->flashMessage->addMessage("API error (ESI kill mail).", FlashMessage::TYPE_WARNING);
            return false;
        }

        try {
            $killTime = new \DateTime($killMailData->killmail_time);
        } catch (\Exception) {
            $this->flashMessage->addMessage('Could not read kill mail time.', FlashMessage::TYPE_WARNING);
            return false;
        }

        $pilot = $this->getPilot($killMailData->victim->character_id ?? 0);
        if (!$pilot) {
            $this->flashMessage->addMessage(
                'Invalid victim. You can only submit requests for your own characters.',
                FlashMessage::TYPE_WARNING
            );
            return false;
        }

        $shipData = $this->apiService->getJsonData(
            "/universe/types/{$killMailData->victim->ship_type_id}/?language=en-us"
        );
        if ($shipData === null) {
            $this->flashMessage->addMessage("API error (ESI ship type).", FlashMessage::TYPE_WARNING);
            return false;
        }

        $systemData = $this->apiService->getJsonData(
            "/universe/systems/$killMailData->solar_system_id/?language=en-us"
        );
        if ($systemData === null) {
            $this->flashMessage->addMessage("API error (ESI solar system).", FlashMessage::TYPE_WARNING);
            return false;
        }

        $corporationData = $this->apiService->getJsonData(
            "/corporations/{$killMailData->victim->corporation_id}/"
        );
        if ($corporationData === null) {
            $this->flashMessage->addMessage("API error (ESI corporation).", FlashMessage::TYPE_WARNING);
            return false;
        }

        $allianceData = null;
        if (isset($corporationData->alliance_id)) {
            $allianceData = $this->apiService->getJsonData("/alliances/$corporationData->alliance_id/");
            if ($allianceData === null) {
                $this->flashMessage->addMessage("API error (ESI alliances).", FlashMessage::TYPE_WARNING);
                return false;
            }
        }

        $request
            ->setCharacter($pilot)
            ->setShip($shipData->name)
            ->setKillTime($killTime)
            ->setSolarSystem($systemData->name)
            ->setCorporationId($killMailData->victim->corporation_id)
            ->setCorporationName($corporationData->name)
            ->setAllianceId($corporationData->alliance_id ?? null)
            ->setAllianceName($allianceData?->name);

        return true;
    }

    private function getPilot(int $pilotId): ?Character
    {
        $pilot = $this->characterRepository->find($pilotId);
        if (!$pilot) {
            return null;
        }

        foreach ($this->userService->getAuthenticatedUser()->getCharacters() as $character) {
            if ($character->getId() === $pilot->getId()) {
                return $pilot;
            }
        }

        return null;
    }
}
