<?php 

   namespace App\DTO;

   use Symfony\Component\Validator\Constraints as Assert;


   class UpdateUserDTO 
   {

        #[Assert\NotBlank(normalizer:'trim')]
        #[Assert\Length(min: 2, max: 255)]
        public string $name;

   }


?>