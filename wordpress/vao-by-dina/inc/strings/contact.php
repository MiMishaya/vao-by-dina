<?php
/**
 * Textes de la page Nous contacter (template-contact.php) : français => malagasy (vide = à traduire).
 * Les libellés déjà présents dans le groupe « Formulaires » de inc/i18n.php ne sont pas redéclarés :
 * une valeur vide ici écraserait leur traduction lors du pré-remplissage.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'Nous contacter' => array(
		// Onglets.
		'DEVENEZ DISTRIBUTEURS'                                                  => 'HO MPANINJARA',
		"DEMANDE D'INFORMATIONS"                                                 => 'FANGATAHANA FANAZAVANA',
		"NOS OFFRES D'EMPLOIS"                                                   => 'IREO ASA ATOLOTRAY',

		// Demande d'informations (formulaire simplifié du 11/12/2026 ; malagasy à faire valider par le client).
		'1. Vos coordonnées'                                                     => '1. Ny mombamomba anao',
		'Nom :'                                                                  => 'Anarana :',
		'Téléphone ou WhatsApp * :'                                              => 'Finday na WhatsApp * :',
		'Adresse e-mail * :'                                                     => 'Adiresy mailaka * :',
		'Vous êtes :'                                                            => 'Ianao dia :',
		'Sélectionner…'                                                          => 'Safidio…',
		'Épicerie / Commerce de détail'                                          => 'Epicerie / Mpivarotra antsinjarany',
		'Distributeur / Grossiste'                                               => 'Mpaninjara / Mpivarotra ambongadiny',
		'Particulier'                                                            => 'Olon-tsotra',
		'Entreprise / Institution'                                               => 'Orinasa / Andrim-panjakana',
		'2. Votre besoin'                                                        => '2. Ny filànao',
		'Produit(s) recherché(s) :'                                              => 'Vokatra tadiavina :',
		'Votre demande / Message :'                                              => 'Ny fangatahanao / Hafatra :',
		'Précisez les formats, les quantités souhaitées, une demande de tarifs ou d’échantillons…' => 'Lazao ny habe, ny habetsahana tadiavina, ny fangatahana vidiny na santionany…',

		// Candidature.
		'Nom * :'                                                                => 'Anarana * :',
		'Prénoms * :'                                                            => 'Fanampin’anarana * :',
		'E-mail * :'                                                             => 'Mailaka * :',
		'Téléphone * :'                                                          => 'Finday * :',

		// Pièces jointes.
		'Formats acceptés : PDF, JPG, PNG – 5 Mo maximum par fichier.'           => 'Endrika ekena : PDF, JPG, PNG – 5 Mo farafahabetsany isaky ny rakitra.',
		'Formats acceptés : PDF, DOC, DOCX, JPG, PNG – 5 Mo maximum par fichier.' => 'Endrika ekena : PDF, DOC, DOCX, JPG, PNG – 5 Mo farafahabetsany isaky ny rakitra.',
		'Fichier de plus de 5 Mo non ajouté : %s'                                => 'Tsy nampidirina ny rakitra mihoatra ny 5 Mo : %s',
		'5 fichiers au maximum : les fichiers en trop n’ont pas été ajoutés.'    => 'Rakitra 5 farafahabetsany : tsy nampidirina ireo rakitra tafahoatra.',
		'8 Mo au total au maximum : les fichiers en trop n’ont pas été ajoutés.' => '8 Mo farafahabetsany raha atambatra : tsy nampidirina ireo rakitra tafahoatra.',

		// Message renvoyé par inc/forms.php quand la validation serveur échoue.
		'Merci de remplir les champs obligatoires avec une adresse e-mail valide.' => 'Fenoy azafady ireo saha tsy maintsy fenoina, miaraka amin’ny adiresy mailaka marina.',

		// Offres d'emploi.
		'Postuler'                                                               => 'Hangataka',
		"Aucune offre d'emploi n'est publiée pour le moment."                    => 'Tsy misy tolotra asa navoaka amin’izao fotoana izao.',
		'Envoyez-nous une candidature spontanée'                                 => 'Alefaso aminay ny fangatahanao asa',
	),
);
