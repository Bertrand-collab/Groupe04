
use Illuminate\Database\Eloquent\Model;

class Utilisateur extends Model
{
    protected $table ='utilisateur';
    protected $primaryKey = 'id_utilisateur';
    public $timestamps = false;
    protected $fillable =[
        'login',
        'mot_de_passe_hash',
        'nom_compet',
        'role',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    protected $hidden =[
        'mot_de_passe_hash',
    ];
}
